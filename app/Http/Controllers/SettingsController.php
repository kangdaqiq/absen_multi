<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;

class SettingsController extends Controller
{
    public function index()
    {
        if (auth()->user() && !auth()->user()->isSuperAdmin()) {
            $schoolId = auth()->user()->school_id;

            // Only get settings for this specific school
            $settings = Setting::where('school_id', $schoolId)
                ->get()
                ->pluck('setting_value', 'setting_key')
                ->toArray();

            // Merge with Global Settings for display
            $globalSettings = Setting::where('school_id', 0)
                ->get()
                ->pluck('setting_value', 'setting_key')
                ->toArray();

            // Union: School settings take precedence
            $settings = collect($settings + $globalSettings);
        } else {
            // Super admin sees global settings (school_id = 0)
            $schoolId = 0;
            $settings = Setting::where('school_id', 0)
                ->get()
                ->pluck('setting_value', 'setting_key');
        }

        $prayerService = app(\App\Services\PrayerTimeService::class);
        $prayerSchedule = $prayerService->getTodaySchedule($schoolId);

        $waGroupClassCount = $schoolId > 0
            ? \App\Models\Kelas::where('school_id', $schoolId)
                ->whereNotNull('wa_group_id')
                ->where('wa_group_id', '!=', '')
                ->where('is_active_report', true)
                ->count()
            : 0;

        return view('settings.index', compact('settings', 'prayerSchedule', 'waGroupClassCount'));
    }

    public function update(Request $request)
    {
        // Handle logo upload
        // Handle logo upload
        if ($request->hasFile('logo')) {
            $request->validate([
                'logo' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:10240', // 10MB
            ]);

            // Get school_id (0 for Super Admin)
            $schoolId = auth()->user()->school_id ?? 0;

            // Upload to storage (Cloudflare R2 with local fallback)
            $path = app(\App\Services\R2StorageService::class)->uploadWithFallback($request->file('logo'), $schoolId, 'logo');

            // Save full path to settings using DB facade to handle composite key correctly
            \Illuminate\Support\Facades\DB::table('settings')->updateOrInsert(
                [
                    'setting_key' => 'logo_filename',
                    'school_id' => $schoolId
                ],
                ['setting_value' => $path]
            );

            if ($schoolId && $schoolId > 0) {
                \App\Models\School::where('id', $schoolId)->update(['logo' => $path]);
            } elseif (config('app.mode') === 'self_hosted') {
                $school = \App\Models\School::first();
                if ($school) {
                    $school->update(['logo' => $path]);
                }
            }
        }

        // Handle License Key for self_hosted mode
        $licenseService = app(\App\Services\LicenseService::class);
        if ($licenseService->isSelfHosted() && (auth()->user()->isSuperAdmin() || auth()->user()->isAdmin()) && $request->has('license_key')) {
            $key = preg_replace('/[^A-Za-z0-9\-]/', '', trim((string) $request->input('license_key')));
            $path = base_path('.env');
            if ($key && file_exists($path)) {
                $env = file_get_contents($path);
                if (str_contains($env, 'LICENSE_KEY=')) {
                    $env = preg_replace('/^LICENSE_KEY=.*$/m', 'LICENSE_KEY=' . $key, $env);
                } else {
                    $env .= "\nLICENSE_KEY=" . $key . "\n";
                }
                file_put_contents($path, $env);
            }
            \Illuminate\Support\Facades\Artisan::call('config:clear');
            $licenseService->clearCache();
        }

        // Handle kop surat upload
        if ($request->hasFile('kop_surat')) {
            $request->validate([
                'kop_surat' => 'required|image|mimes:jpeg,png,jpg|max:5120', // 5MB
            ]);

            $schoolId = auth()->user()->school_id ?? 0;
            $path = app(\App\Services\R2StorageService::class)->uploadWithFallback($request->file('kop_surat'), $schoolId, 'logo');

            \Illuminate\Support\Facades\DB::table('settings')->updateOrInsert(
                [
                    'setting_key' => 'kop_surat',
                    'school_id' => $schoolId
                ],
                ['setting_value' => $path]
            );
        }

        // Handle custom PWA logo upload
        if ($request->hasFile('pwa_logo')) {
            $request->validate([
                'pwa_logo' => 'required|image|mimes:jpeg,png,jpg,webp,svg|max:5120', // 5MB
            ]);

            $schoolId = auth()->user()->school_id ?? 0;
            $path = app(\App\Services\R2StorageService::class)->uploadWithFallback($request->file('pwa_logo'), $schoolId, 'logo');

            \Illuminate\Support\Facades\DB::table('settings')->updateOrInsert(
                [
                    'setting_key' => 'pwa_logo_filename',
                    'school_id' => $schoolId
                ],
                ['setting_value' => $path]
            );
        }

        $data = $request->except('_token', '_method', 'logo', 'license_key', 'kop_surat', 'pwa_logo', 'prayer_reminder_list_submitted');

        // Handle checkboxes (they don't send data when unchecked)
        $checkboxSettings = [
            'enable_checkout_attendance',
            'enable_checkout_teacher',
            'enable_birthday_greeting',
            'notification_wa_siswa',
            'notification_wa_ortu',
            'notification_tele_siswa',
            'notification_tele_ortu',
            'geofence_enabled',
            'prayer_enabled',
            'prayer_reminder_enabled',
        ];

        foreach ($checkboxSettings as $checkbox) {
            if (!isset($data[$checkbox])) {
                $data[$checkbox] = 'false';
            }
        }

        // Handle prayer_active_list checkbox array
        if ($request->has('prayer_active_list')) {
            $data['prayer_active_list'] = json_encode(array_values((array) $request->input('prayer_active_list', [])));
        }

        // Handle prayer_reminder_list checkbox array (mendukung kondisi semua tidak dicentang)
        if ($request->has('prayer_reminder_list_submitted') || $request->has('prayer_reminder_list')) {
            $allowedReminderPrayers = ['tahajud', 'subuh', 'dhuha', 'dzuhur', 'ashar', 'maghrib', 'isya'];
            $selectedReminders = array_values(array_intersect(
                $allowedReminderPrayers,
                array_map('strtolower', (array) $request->input('prayer_reminder_list', []))
            ));
            $data['prayer_reminder_list'] = json_encode($selectedReminders);
        }

        if (isset($data['prayer_reminder_minutes_before'])) {
            $data['prayer_reminder_minutes_before'] = (string) max(0, min(60, (int) $data['prayer_reminder_minutes_before']));
        }

        if (array_key_exists('prayer_reminder_tahajud_time', $data)) {
            $rawTahajud = trim((string) $data['prayer_reminder_tahajud_time']);
            $data['prayer_reminder_tahajud_time'] = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $rawTahajud)
                ? $rawTahajud
                : '03:00';
        }

        // Get and validate school_id
        $schoolId = auth()->user()->school_id ?? 0;

        // Ensure school_id is valid (allow 0 for Super Admin)
        if ((!$schoolId && $schoolId !== 0) && !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'User tidak memiliki school_id yang valid. Hubungi Super Admin.');
        }

        foreach ($data as $key => $value) {
            \Illuminate\Support\Facades\DB::table('settings')->updateOrInsert(
                [
                    'setting_key' => $key,
                    'school_id' => $schoolId
                ],
                ['setting_value' => $value]
            );

            // Sync with School fields if school_id is set
            if ($schoolId && $schoolId > 0) {
                if ($key === 'nama_sekolah') {
                    \App\Models\School::where('id', $schoolId)->update(['name' => $value]);
                }
            } elseif (config('app.mode') === 'self_hosted') {
                $school = \App\Models\School::first();
                if ($school && $key === 'nama_sekolah') {
                    $school->update(['name' => $value]);
                }
            }
        }

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }

    public function telegramIndex()
    {
        $user = auth()->user();
        $school = $user?->school;
        $isTelegramEnabled = $school ? (bool) $school->wa_enabled : true;

        if ($user && !$user->isSuperAdmin()) {
            $schoolId = $user->school_id;

            // Only get settings for this specific school
            $settings = Setting::where('school_id', $schoolId)
                ->get()
                ->pluck('setting_value', 'setting_key')
                ->toArray();

            // Merge with Global Settings for display
            $globalSettings = Setting::where('school_id', 0)
                ->get()
                ->pluck('setting_value', 'setting_key')
                ->toArray();

            // Union: School settings take precedence
            $settings = collect($settings + $globalSettings);
        } else {
            // Super admin sees global settings (school_id = 0)
            $settings = Setting::where('school_id', 0)
                ->get()
                ->pluck('setting_value', 'setting_key');
        }

        return view('settings.telegram', compact('settings', 'isTelegramEnabled', 'school'));
    }

    public function telegramUpdate(Request $request)
    {
        $user = auth()->user();
        $school = $user?->school;
        if ($school && !$school->wa_enabled) {
            return back()->with('error', 'Fitur Telegram Bot terkunci karena modul WhatsApp/Bot dinonaktifkan untuk sekolah ini.');
        }

        $data = $request->except(['_token', '_method']);

        // Handle checkboxes (they don't send data when unchecked)
        $checkboxSettings = [
            'telegram_enabled',
        ];

        foreach ($checkboxSettings as $checkbox) {
            if (!isset($data[$checkbox])) {
                $data[$checkbox] = 'false';
            }
        }

        // Get and validate school_id
        $schoolId = auth()->user()->school_id ?? 0;

        // Ensure school_id is valid (allow 0 for Super Admin)
        if ((!$schoolId && $schoolId !== 0) && !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'User tidak memiliki school_id yang valid. Hubungi Super Admin.');
        }

        foreach ($data as $key => $value) {
            \Illuminate\Support\Facades\DB::table('settings')->updateOrInsert(
                [
                    'setting_key' => $key,
                    'school_id' => $schoolId
                ],
                ['setting_value' => $value]
            );

            // Sync with School fields if school_id is set
            if ($schoolId && $schoolId > 0) {
                if ($key === 'telegram_bot_token') {
                    \App\Models\School::where('id', $schoolId)->update(['telegram_bot_token' => $value]);
                } elseif ($key === 'telegram_enabled') {
                    \App\Models\School::where('id', $schoolId)->update(['telegram_enabled' => $value === 'true']);
                }
            } elseif (config('app.mode') === 'self_hosted') {
                $school = \App\Models\School::first();
                if ($school) {
                    if ($key === 'telegram_bot_token') {
                        $school->update(['telegram_bot_token' => $value]);
                    } elseif ($key === 'telegram_enabled') {
                        $school->update(['telegram_enabled' => $value === 'true']);
                    }
                }
            }
        }

        return redirect()->route('settings.telegram')->with('success', 'Pengaturan Telegram berhasil disimpan.');
    }
}
