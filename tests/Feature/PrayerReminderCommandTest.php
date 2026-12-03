<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MessageQueue;
use App\Models\NotificationTemplate;
use App\Models\School;
use App\Models\Setting;
use App\Models\User;
use App\Services\PrayerTimeService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PrayerReminderCommandTest extends TestCase
{
    protected School $school;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'app.mode' => 'hosted',
        ]);
        DB::purge('sqlite');

        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('school');
            $table->string('code')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('wa_enabled')->default(true);
            $table->timestamp('expired_at')->nullable();
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('username')->nullable();
            $table->string('email')->nullable();
            $table->string('password_hash')->nullable();
            $table->string('plain_password')->nullable();
            $table->string('role')->default('admin');
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('fcm_token')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('setting_key');
            $table->text('setting_value')->nullable();
            $table->unsignedBigInteger('school_id')->default(0);
            $table->primary(['setting_key', 'school_id']);
        });

        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kelas');
            $table->string('tingkat')->nullable();
            $table->unsignedBigInteger('wali_kelas_id')->nullable();
            $table->unsignedBigInteger('wali_kelas_2_id')->nullable();
            $table->string('wa_group_id')->nullable();
            $table->boolean('is_active_attendance')->default(true);
            $table->boolean('is_active_report')->default(true);
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('jurusan_id')->nullable();
        });

        Schema::create('message_queues', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('phone_number');
            $table->text('message');
            $table->string('status')->default('pending');
            $table->integer('priority')->default(0);
            $table->timestamp('scheduled_at')->nullable();
            $table->integer('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->integer('retry_count')->default(0);
            $table->timestamps();
        });

        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('category');
            $table->string('title')->nullable();
            $table->text('content');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $this->school = School::create([
            'name'       => 'SMK Islam Test',
            'type'       => 'school',
            'code'       => 'SCH-SHOLAT',
            'is_active'  => true,
            'wa_enabled' => true,
            'expired_at' => now()->addMonth(),
        ]);

        $this->admin = User::create([
            'full_name'     => 'Admin Sekolah',
            'username'      => 'admin_sholat',
            'email'         => 'admin@sholat.test',
            'password_hash' => Hash::make('secret123'),
            'role'          => 'admin',
            'school_id'     => $this->school->id,
        ]);

        Kelas::create([
            'nama_kelas'       => 'X RPL 1',
            'wa_group_id'      => '120363000000001@g.us',
            'is_active_report' => true,
            'school_id'        => $this->school->id,
        ]);

        Kelas::create([
            'nama_kelas'       => 'X RPL 2 (Nonaktif WA)',
            'wa_group_id'      => '120363000000002@g.us',
            'is_active_report' => false,
            'school_id'        => $this->school->id,
        ]);

        Kelas::create([
            'nama_kelas'       => 'X RPL 3 (Tanpa Grup)',
            'wa_group_id'      => null,
            'is_active_report' => true,
            'school_id'        => $this->school->id,
        ]);
    }

    public function test_school_admin_can_toggle_prayer_reminder_settings(): void
    {
        $response = $this->actingAs($this->admin)->put(route('settings.update'), [
            'prayer_reminder_enabled'        => 'true',
            'prayer_reminder_minutes_before' => '10',
            'prayer_reminder_tahajud_time'   => '03:15',
            'prayer_reminder_list_submitted' => '1',
            'prayer_reminder_list'           => ['tahajud', 'subuh', 'dhuha', 'dzuhur', 'ashar', 'maghrib', 'isya'],
        ]);

        $response->assertRedirect();
        $this->assertEquals('true', Setting::getVal('prayer_reminder_enabled', 'false', $this->school->id));
        $this->assertEquals('10', Setting::getVal('prayer_reminder_minutes_before', '5', $this->school->id));
        $this->assertEquals('03:15', Setting::getVal('prayer_reminder_tahajud_time', '03:00', $this->school->id));
        $this->assertEquals(
            ['tahajud', 'subuh', 'dhuha', 'dzuhur', 'ashar', 'maghrib', 'isya'],
            json_decode(Setting::getVal('prayer_reminder_list', '[]', $this->school->id), true)
        );

        // Disable via settings (unchecked checkbox + uncheck all prayers)
        $this->actingAs($this->admin)->put(route('settings.update'), [
            'prayer_reminder_minutes_before' => '5',
            'prayer_reminder_list_submitted' => '1',
        ]);

        $this->assertEquals('false', Setting::getVal('prayer_reminder_enabled', 'true', $this->school->id));
        $this->assertEquals([], json_decode(Setting::getVal('prayer_reminder_list', '[]', $this->school->id), true));
    }

    public function test_command_skips_school_when_prayer_reminder_is_disabled(): void
    {
        Setting::create([
            'school_id'     => $this->school->id,
            'setting_key'   => 'prayer_reminder_enabled',
            'setting_value' => 'false',
        ]);

        $date = Carbon::parse('2026-12-03', 'Asia/Jakarta');
        $schedule = app(PrayerTimeService::class)->getTodaySchedule($this->school->id, $date);

        $this->artisan('absen:prayer-reminder', [
            '--school' => $this->school->id,
            '--now'    => '2026-12-03 ' . $schedule['dhuha'],
        ])->assertExitCode(0);

        $this->assertDatabaseCount('message_queues', 0);
    }

    public function test_command_sends_dhuha_and_five_daily_prayers_to_active_class_groups_without_duplicates(): void
    {
        DB::table('settings')->insert([
            ['school_id' => $this->school->id, 'setting_key' => 'prayer_reminder_enabled', 'setting_value' => 'true'],
            ['school_id' => $this->school->id, 'setting_key' => 'prayer_reminder_minutes_before', 'setting_value' => '5'],
            ['school_id' => $this->school->id, 'setting_key' => 'prayer_reminder_list', 'setting_value' => json_encode(['subuh', 'dhuha', 'dzuhur', 'ashar', 'maghrib', 'isya'])],
        ]);

        // Thursday 2026-12-03
        $date = Carbon::parse('2026-12-03', 'Asia/Jakarta');
        $schedule = app(PrayerTimeService::class)->getTodaySchedule($this->school->id, $date);

        foreach (['subuh', 'dhuha', 'dzuhur', 'ashar', 'maghrib', 'isya'] as $prayer) {
            $triggerTime = Carbon::createFromFormat('Y-m-d H:i', '2026-12-03 ' . $schedule[$prayer], 'Asia/Jakarta')
                ->subMinutes(5)
                ->format('Y-m-d H:i');

            $this->artisan('absen:prayer-reminder', [
                '--school' => $this->school->id,
                '--now'    => $triggerTime,
            ])->assertExitCode(0);

            // Running again 1 minute later should NOT create duplicate messages
            $oneMinLater = Carbon::createFromFormat('Y-m-d H:i', $triggerTime, 'Asia/Jakarta')
                ->addMinute()
                ->format('Y-m-d H:i');

            $this->artisan('absen:prayer-reminder', [
                '--school' => $this->school->id,
                '--now'    => $oneMinLater,
            ])->assertExitCode(0);
        }

        // 6 prayers * 1 eligible active class group = 6 queued messages
        $this->assertDatabaseCount('message_queues', 6);
        $this->assertEquals(
            ['120363000000001@g.us'],
            MessageQueue::query()->distinct()->pluck('phone_number')->all()
        );

        $messages = MessageQueue::orderBy('id')->pluck('message')->all();
        $this->assertStringContainsString('SHOLAT SUBUH', $messages[0]);
        $this->assertStringContainsString('SHOLAT DHUHA', $messages[1]);
        $this->assertStringContainsString('SHOLAT DZUHUR', $messages[2]);
        $this->assertStringContainsString('SHOLAT ASHAR', $messages[3]);
        $this->assertStringContainsString('SHOLAT MAGHRIB', $messages[4]);
        $this->assertStringContainsString('SHOLAT ISYA', $messages[5]);
    }

    public function test_friday_dzuhur_reminder_uses_jumat_label_and_respects_enabled_prayer_filter(): void
    {
        DB::table('settings')->insert([
            ['school_id' => $this->school->id, 'setting_key' => 'prayer_reminder_enabled', 'setting_value' => 'true'],
            ['school_id' => $this->school->id, 'setting_key' => 'prayer_reminder_minutes_before', 'setting_value' => '0'],
            // Only dzuhur enabled; dhuha omitted
            ['school_id' => $this->school->id, 'setting_key' => 'prayer_reminder_list', 'setting_value' => json_encode(['dzuhur'])],
        ]);

        // Friday 2026-12-04
        $date = Carbon::parse('2026-12-04', 'Asia/Jakarta');
        $schedule = app(PrayerTimeService::class)->getTodaySchedule($this->school->id, $date);

        // At Dhuha time: should NOT send because dhuha is not in prayer_reminder_list
        $this->artisan('absen:prayer-reminder', [
            '--school' => $this->school->id,
            '--now'    => '2026-12-04 ' . $schedule['dhuha'],
        ])->assertExitCode(0);
        $this->assertDatabaseCount('message_queues', 0);

        // At Dzuhur time on Friday: sends Sholat Jumat reminder
        $this->artisan('absen:prayer-reminder', [
            '--school' => $this->school->id,
            '--now'    => '2026-12-04 ' . $schedule['dzuhur'],
        ])->assertExitCode(0);

        $this->assertDatabaseCount('message_queues', 1);
        $this->assertStringContainsString('SHOLAT JUMAT', MessageQueue::first()->message);
    }

    public function test_custom_template_from_settings_and_notification_template_are_applied(): void
    {
        // 1. Custom template via NotificationTemplate (when settings textarea is empty)
        NotificationTemplate::create([
            'school_id' => $this->school->id,
            'category'  => 'prayer_reminder',
            'title'     => 'Kustom Dhuha',
            'content'   => '[VARIASI] {sholat} untuk {kelas} pukul {waktu} di {nama_sekolah}',
            'is_active' => true,
        ]);

        DB::table('settings')->insert([
            ['school_id' => $this->school->id, 'setting_key' => 'prayer_reminder_enabled', 'setting_value' => 'true'],
            ['school_id' => $this->school->id, 'setting_key' => 'prayer_reminder_minutes_before', 'setting_value' => '5'],
            ['school_id' => $this->school->id, 'setting_key' => 'prayer_reminder_list', 'setting_value' => json_encode(['dhuha', 'ashar'])],
        ]);

        $date = Carbon::parse('2026-12-03', 'Asia/Jakarta');
        $schedule = app(PrayerTimeService::class)->getTodaySchedule($this->school->id, $date);

        $dhuhaTrigger = Carbon::createFromFormat('Y-m-d H:i', '2026-12-03 ' . $schedule['dhuha'], 'Asia/Jakarta')
            ->subMinutes(5)
            ->format('Y-m-d H:i');

        $this->artisan('absen:prayer-reminder', [
            '--school' => $this->school->id,
            '--now'    => $dhuhaTrigger,
        ])->assertExitCode(0);

        $firstMsg = MessageQueue::first()->message;
        $this->assertStringContainsString('[VARIASI] Sholat Dhuha untuk X RPL 1 pukul ' . $schedule['dhuha'] . ' WIB di SMK Islam Test', $firstMsg);

        // 2. Custom template saved directly in Settings overrides NotificationTemplate
        $this->actingAs($this->admin)->put(route('settings.update'), [
            'prayer_reminder_enabled'        => 'true',
            'prayer_reminder_minutes_before' => '5',
            'prayer_reminder_list_submitted' => '1',
            'prayer_reminder_list'           => ['dhuha', 'ashar'],
            'prayer_reminder_template'       => '[SETTINGS] {sholat_upper} ({menit}m) -> {kelas} @ {jam} {zona_waktu}',
        ]);

        $asharTrigger = Carbon::createFromFormat('Y-m-d H:i', '2026-12-03 ' . $schedule['ashar'], 'Asia/Jakarta')
            ->subMinutes(5)
            ->format('Y-m-d H:i');

        $this->artisan('absen:prayer-reminder', [
            '--school' => $this->school->id,
            '--now'    => $asharTrigger,
        ])->assertExitCode(0);

        $secondMsg = MessageQueue::orderByDesc('id')->first()->message;
        $this->assertStringContainsString('[SETTINGS] SHOLAT ASHAR (5m) -> X RPL 1 @ ' . $schedule['ashar'] . ' WIB', $secondMsg);
    }

    public function test_tahajud_reminder_uses_custom_time_from_school_settings(): void
    {
        $this->actingAs($this->admin)->put(route('settings.update'), [
            'prayer_reminder_enabled'        => 'true',
            'prayer_reminder_minutes_before' => '5',
            'prayer_reminder_tahajud_time'   => '03:20',
            'prayer_reminder_list_submitted' => '1',
            'prayer_reminder_list'           => ['tahajud'],
        ]);

        // Before trigger time (03:10) -> should not send
        $this->artisan('absen:prayer-reminder', [
            '--school' => $this->school->id,
            '--now'    => '2026-12-03 03:10',
        ])->assertExitCode(0);
        $this->assertDatabaseCount('message_queues', 0);

        // At trigger time (03:20 - 5 min = 03:15) -> sends Sholat Tahajud reminder
        $this->artisan('absen:prayer-reminder', [
            '--school' => $this->school->id,
            '--now'    => '2026-12-03 03:15',
        ])->assertExitCode(0);

        // Running again 1 minute later should not duplicate
        $this->artisan('absen:prayer-reminder', [
            '--school' => $this->school->id,
            '--now'    => '2026-12-03 03:16',
        ])->assertExitCode(0);

        $this->assertDatabaseCount('message_queues', 1);
        $msg = MessageQueue::first()->message;
        $this->assertStringContainsString('WAKTU SHOLAT TAHAJUD', $msg);
        $this->assertStringContainsString('Sholat Tahajud', $msg);
    }
}
