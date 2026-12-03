<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;


use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Helper to get time setting or default
$getTime = function ($key, $default) {
    try {
        return \App\Models\Setting::where('setting_key', $key)->value('setting_value') ?: $default;
    } catch (\Exception $e) {
        return $default;
    }
};

// Run every minute to allow per-school scheduling logic in Commands
Schedule::command('absen:process-daily')->everyMinute()->withoutOverlapping(10);
Schedule::command('absen:daily-report')->everyMinute()->withoutOverlapping(10);
Schedule::command('absen:kegiatan-report')->everyMinute()->withoutOverlapping(5);

Schedule::command('wa:process')->everyMinute()->withoutOverlapping(5);
Schedule::command('wa:reconnect')->everyFiveMinutes()->withoutOverlapping(10);

// Auto-check QRIS ShopeePay mutations for unpaid subscriptions
Schedule::command('qris:check-shopee')->everyMinute()->withoutOverlapping(5);

// Daily Abnormal Attendance Check
Schedule::command('absen:check-abnormal')->everyMinute()->withoutOverlapping()
    ->when(function () {
        try {
            return \App\Models\Setting::where('setting_key', 'absence_notification_enabled')
                ->value('setting_value') !== 'false';
        } catch (\Exception $e) {
            return true; // Default enabled
        }
    });

// Full SQL Database Backup (Self-hosted: 2 hari sekali pada jam 02:00 AM, Hosted: harian pada jam 02:00 AM)
if (config('app.mode') === 'self_hosted') {
    Schedule::command('db:backup')->cron('0 2 */2 * *')->withoutOverlapping();
} else {
    Schedule::command('db:backup')->dailyAt('02:00')->withoutOverlapping();
}

// Auto-delete old attendance history per school quota (Runs at 01:00 AM)
Schedule::command('absen:auto-delete-history')->dailyAt('01:00')->withoutOverlapping();

// Auto-clean API logs older than 7 days per school (Runs at 01:30 AM)
Schedule::command('absen:clean-api-logs --days=7')->dailyAt('01:30')->withoutOverlapping();

// Auto-clean orphan storage files older than 24 hours (Runs daily at 03:00 AM)
Schedule::command('storage:clean-orphans --hours=24 --force')->dailyAt('03:00')->withoutOverlapping();

// Refresh license validation cache (Runs at 00:30 AM) — only in self_hosted mode
Schedule::command('license:validate')->dailyAt('00:30')->withoutOverlapping();

// Daily Subscription and Package Check (Runs at 08:00 AM)
Schedule::command('subscription:check')->dailyAt('08:00')->withoutOverlapping();

// Kirim Ucapan Selamat Ulang Tahun ke Guru & Siswa (Runs at 00:01 AM)
Schedule::command('absen:send-birthdays')->dailyAt('00:01')->withoutOverlapping();

// Kirim Reminder Last Seen ke Guru, Siswa & Ortu (Runs every 2 hours)
Schedule::command('absen:send-last-seen-reminder')->everyTwoHours()->withoutOverlapping(10);

// Kirim Push Notification ke Guru Pengajar 5 Menit Sebelum Pelajaran Dimulai
Schedule::command('absen:notify-jadwal-mengajar --minutes=5')->everyMinute()->withoutOverlapping(5);

// Kirim Pengingat Sholat 5 Waktu & Dhuha ke Grup WhatsApp Kelas
Schedule::command('absen:prayer-reminder')->everyMinute()->withoutOverlapping(5);

