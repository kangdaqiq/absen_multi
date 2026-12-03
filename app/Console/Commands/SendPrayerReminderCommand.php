<?php

namespace App\Console\Commands;

use App\Models\Kelas;
use App\Models\MessageQueue;
use App\Models\School;
use App\Models\Setting;
use App\Services\PrayerTimeService;
use App\Services\WhatsAppMessageTemplates;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SendPrayerReminderCommand extends Command
{
    protected $signature = 'absen:prayer-reminder
                            {--school= : ID sekolah khusus (opsional)}
                            {--prayer= : Sholat tertentu: tahajud, subuh, dhuha, dzuhur, ashar, maghrib, isya (opsional)}
                            {--now= : Simulasi waktu lokal Y-m-d H:i (opsional)}
                            {--force : Paksa kirim tanpa cek jam & duplikat}';

    protected $description = 'Kirim pengingat jadwal sholat 5 waktu, tahajud & dhuha ke grup WhatsApp kelas';

    private const ALL_PRAYERS = ['tahajud', 'subuh', 'dhuha', 'dzuhur', 'ashar', 'maghrib', 'isya'];

    public function handle(PrayerTimeService $prayerService): int
    {
        $schoolOption = $this->option('school');
        $query = School::query();

        if ($schoolOption) {
            $query->where('id', (int) $schoolOption);
        } else {
            $query->where('is_active', true);
        }

        $schools = $query->get();
        if ($schools->isEmpty()) {
            $this->warn('Tidak ada sekolah aktif ditemukan.');
            return self::SUCCESS;
        }

        foreach ($schools as $school) {
            try {
                $this->processSchool($school, $prayerService);
            } catch (\Throwable $e) {
                Log::error("[PrayerReminder] Error processing school #{$school->id} ({$school->name}): " . $e->getMessage(), [
                    'exception' => $e,
                ]);
                $this->error("Error sekolah #{$school->id} ({$school->name}): " . $e->getMessage());
            }
        }

        return self::SUCCESS;
    }

    private function processSchool(School $school, PrayerTimeService $prayerService): void
    {
        $force = (bool) $this->option('force');

        if (!$force && !$school->isWaActive()) {
            return;
        }

        $enabled = Setting::getVal('prayer_reminder_enabled', 'false', $school->id);
        if (!$force && $enabled !== 'true') {
            return;
        }

        $prayerSettings = $prayerService->getSchoolPrayerSettings($school->id);
        $tz = $prayerSettings['timezone'] ?: 'Asia/Jakarta';
        $nowOption = $this->option('now');
        $now = $nowOption ? Carbon::parse($nowOption, $tz) : Carbon::now($tz);
        $today = $now->format('Y-m-d');

        $schedule = $prayerService->getTodaySchedule($school->id, $now);

        $tzLabel = match ((int) $prayerSettings['timezone_offset']) {
            8       => 'WITA',
            9       => 'WIT',
            default => 'WIB',
        };

        $rawList = Setting::getVal('prayer_reminder_list', null, $school->id);
        if ($rawList === null) {
            $enabledPrayers = self::ALL_PRAYERS;
        } else {
            $decoded = json_decode($rawList, true);
            $enabledPrayers = is_array($decoded)
                ? array_values(array_intersect(self::ALL_PRAYERS, array_map('strtolower', $decoded)))
                : self::ALL_PRAYERS;
        }

        $filterPrayer = $this->option('prayer') ? strtolower((string) $this->option('prayer')) : null;
        if ($filterPrayer) {
            $enabledPrayers = array_values(array_intersect($enabledPrayers, [$filterPrayer]));
        }

        if (empty($enabledPrayers)) {
            return;
        }

        $minutesBefore = max(0, min(60, (int) Setting::getVal('prayer_reminder_minutes_before', '5', $school->id)));

        $classes = Kelas::where('school_id', $school->id)
            ->whereNotNull('wa_group_id')
            ->where('wa_group_id', '!=', '')
            ->where('is_active_report', true)
            ->get();

        if ($classes->isEmpty()) {
            return;
        }

        $isFriday = ($now->dayOfWeekIso === 5);
        $tanggalLabel = $now->copy()->locale('id')->translatedFormat('l, d F Y');

        foreach ($enabledPrayers as $prayerKey) {
            if ($prayerKey === 'tahajud') {
                $rawTahajud = Setting::getVal('prayer_reminder_tahajud_time', '03:00', $school->id);
                $prayerTimeStr = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $rawTahajud) ? $rawTahajud : '03:00';
            } else {
                if (empty($schedule[$prayerKey])) {
                    continue;
                }
                $prayerTimeStr = $schedule[$prayerKey];
            }
            $prayerCarbon = Carbon::createFromFormat('Y-m-d H:i', "{$today} {$prayerTimeStr}", $tz);
            $triggerAt = $prayerCarbon->copy()->subMinutes($minutesBefore);
            $windowEnd = $triggerAt->copy()->addMinutes(5);

            if (!$force) {
                if ($now->lt($triggerAt) || $now->gt($windowEnd)) {
                    continue;
                }

                $dedupKey = "last_prayer_reminder_{$prayerKey}";
                $lastSent = Setting::where('school_id', $school->id)
                    ->where('setting_key', $dedupKey)
                    ->value('setting_value');

                if ($lastSent === $today) {
                    continue;
                }
            }

            $queuedCount = 0;
            foreach ($classes as $kelas) {
                $message = WhatsAppMessageTemplates::prayerReminderClass(
                    prayerKey: $prayerKey,
                    prayerTime: $prayerTimeStr,
                    namaKelas: $kelas->nama_kelas,
                    tanggalLabel: $tanggalLabel,
                    tzLabel: $tzLabel,
                    minutesBefore: $minutesBefore,
                    isFriday: $isFriday,
                    schoolId: $school->id
                );

                $mq = new MessageQueue([
                    'school_id'    => $school->id,
                    'phone_number' => $kelas->wa_group_id,
                    'message'      => $message,
                    'status'       => 'pending',
                    'priority'     => 8,
                    'scheduled_at' => now(),
                    'created_at'   => now(),
                ]);
                $mq->bypass_last_seen = true;
                if ($mq->save()) {
                    $queuedCount++;
                }
            }

            if ($queuedCount > 0) {
                DB::table('settings')->updateOrInsert(
                    [
                        'school_id'   => $school->id,
                        'setting_key' => "last_prayer_reminder_{$prayerKey}",
                    ],
                    [
                        'setting_value' => $today,
                    ]
                );

                $this->info("[{$school->name}] Pengingat {$prayerKey} ({$prayerTimeStr} {$tzLabel}) diantrekan ke {$queuedCount} grup kelas.");
            }
        }
    }
}
