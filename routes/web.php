<?php

use Illuminate\Support\Facades\Route;


use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\DeviceController;

// ── License Pages (no auth, no license check — must be first) ────────────
Route::get('/license/invalid', fn () => view('license.invalid'))->name('license.invalid');
Route::post('/license/update-key', function (\Illuminate\Http\Request $request) {
    $licenseService = app(\App\Services\LicenseService::class);
    if (!$licenseService->isSelfHosted()) abort(403);
    $key = preg_replace('/[^A-Za-z0-9\-]/', '', trim((string) $request->input('license_key')));
    if ($key) {
        $path = base_path('.env');
        if (file_exists($path)) {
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
    return redirect('/');
})->name('license.update-key');
Route::get('/license/expired', fn () => view('license.expired', [
    'licenseExpiredAt' => cache()->get('license_expired_at'),
]))->name('license.expired');


Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ── Stream Foto Siswa (Mendukung External Drive & Public Storage) ──────────
Route::get('/siswa/photo/{filename}', [SiswaController::class, 'showPhoto'])
    ->where('filename', '.*')
    ->name('siswa.photo');

// ── Portal Pengajuan Izin & Sakit Mandiri (Publik) ────────────
Route::get('/pengajuan-izin/{schoolCode?}', [App\Http\Controllers\PortalIzinController::class, 'index'])->name('portal-izin.index');
Route::get('/portal-izin/search', [App\Http\Controllers\PortalIzinController::class, 'searchStudent'])->name('portal-izin.search');
Route::post('/pengajuan-izin', [App\Http\Controllers\PortalIzinController::class, 'store'])->name('portal-izin.store');
Route::get('/pengajuan-izin/status/{code}', [App\Http\Controllers\PortalIzinController::class, 'status'])->name('portal-izin.status');

// ── Download Aplikasi Mobile Android Jagat Absen (Publik via QR & Direct Link) ────────────
Route::get('/app/download', [DashboardController::class, 'downloadAndroidApp'])->name('public.download.android');
Route::get('/download/android', [DashboardController::class, 'downloadAndroidApp']);

// ── Galeri Publik Dokumentasi KBM & Jurnal Guru (Tanpa Login / Akses Publik Pakai Username Guru) ────────────
Route::get('/dokumentasi-kbm/{identifier}', [App\Http\Controllers\AbsensiPelajaranController::class, 'publicDokumentasiGuru'])->name('publik.dokumentasi-guru');
// ── RFIDv2 Device Simulator (Publik untuk Pengembang & Integrator) ────────────
Route::get('/simulator', fn () => response()->file(public_path('rfid-simulator.html')))->name('public.simulator');
Route::get('/rfid-simulator', fn () => response()->file(public_path('rfid-simulator.html')));

// ── Dokumentasi REST API RFIDv2 (Publik) ────────────
Route::get('/docs/DOKUMENTASI_API_RFIDV2.md', function () {
    $path = base_path('docs/DOKUMENTASI_API_RFIDV2.md');
    if (!file_exists($path)) abort(404);
    if (request()->has('raw') || request()->has('download')) {
        return response()->file($path, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="DOKUMENTASI_API_RFIDV2.md"',
        ]);
    }
    $markdown = file_get_contents($path);
    $htmlContent = \Illuminate\Support\Str::markdown($markdown);
    return view('docs.rfid-v2', compact('htmlContent'));
})->name('public.docs.rfid-v2');
Route::get('/docs/rfid-v2', fn () => redirect('/docs/DOKUMENTASI_API_RFIDV2.md'));
Route::get('/docs/rfid', fn () => redirect('/docs/DOKUMENTASI_API_RFIDV2.md'));

// ── Log Request Inspector (Wajib Login & Multi-Tenant Scoped) ────────────
Route::middleware(['auth'])->group(function () {
    Route::get('/log-request', [App\Http\Controllers\PublicLogController::class, 'index'])->name('public-logs.index');
    Route::get('/log-requests', [App\Http\Controllers\PublicLogController::class, 'index']);
    Route::get('/public-logs', [App\Http\Controllers\PublicLogController::class, 'index']);
    Route::get('/log-request/data', [App\Http\Controllers\PublicLogController::class, 'getData'])->name('public-logs.data');
    Route::post('/log-request/test', [App\Http\Controllers\PublicLogController::class, 'testPing'])->name('public-logs.test');
    Route::post('/log-request/clear', [App\Http\Controllers\PublicLogController::class, 'clearLogs'])->name('public-logs.clear');
});

// ── Public E-Invoice & Payment Gateway (Tanpa Login) ────────────
use App\Http\Controllers\PublicInvoiceController;
Route::get('/invoice/{token}', [PublicInvoiceController::class, 'show'])->name('invoice.show');
Route::get('/invoice/{token}/status', [PublicInvoiceController::class, 'checkStatus'])->name('invoice.status');

// Super Admin Routes
Route::middleware(['auth', 'self_hosted_guard'])->prefix('super-admin')->name('super-admin.')->group(function () {
    Route::post('/leave-impersonate', [App\Http\Controllers\SuperAdmin\ImpersonationController::class, 'leave'])->name('leave-impersonate');

    Route::middleware('role:super_admin')->group(function () {

        Route::get('/dashboard', [App\Http\Controllers\SuperAdmin\DashboardController::class, 'index'])->name('dashboard');

        // Schools Management
        Route::resource('schools', App\Http\Controllers\SuperAdmin\SchoolController::class);
        Route::post('schools/{school}/direct-login', [App\Http\Controllers\SuperAdmin\ImpersonationController::class, 'loginSchool'])->name('schools.direct-login');
        Route::patch('schools/{school}/toggle-bot', [App\Http\Controllers\SuperAdmin\SchoolController::class, 'toggleBot'])->name('schools.toggle-bot');
        Route::patch('schools/{school}/toggle-photo', [App\Http\Controllers\SuperAdmin\SchoolController::class, 'togglePhoto'])->name('schools.toggle-photo');
        Route::patch('schools/{school}/toggle-face', [App\Http\Controllers\SuperAdmin\SchoolController::class, 'toggleFace'])->name('schools.toggle-face');
        Route::patch('schools/{school}/toggle-dok-kbm', [App\Http\Controllers\SuperAdmin\SchoolController::class, 'toggleDokKbm'])->name('schools.toggle-dok-kbm');
        Route::patch('schools/{school}/storage-quota', [App\Http\Controllers\SuperAdmin\SchoolController::class, 'updateStorageQuota'])->name('schools.storage-quota');
        Route::post('schools/{school}/send-invoice-wa', function (\App\Models\School $school, \App\Services\SubscriptionNotificationService $service) {
            $res = $service->sendRenewalInvoiceWhatsApp($school);
            return back()->with($res['success'] ? 'success' : 'error', $res['message']);
        })->name('schools.send-invoice-wa');

        // Storage Server & Client Quota Management
        Route::get('/storage', [App\Http\Controllers\SuperAdmin\StorageServerController::class, 'index'])->name('storage.index');
        Route::post('/storage/quota', [App\Http\Controllers\SuperAdmin\StorageServerController::class, 'updateQuota'])->name('storage.update-quota');
        Route::post('/storage/schools/{school}/sync', [App\Http\Controllers\SuperAdmin\StorageServerController::class, 'syncSchool'])->name('storage.sync-school');
        Route::post('/storage/sync-all', [App\Http\Controllers\SuperAdmin\StorageServerController::class, 'syncAll'])->name('storage.sync-all');
        Route::post('/storage/recalculate', [App\Http\Controllers\SuperAdmin\StorageServerController::class, 'recalculate'])->name('storage.recalculate');
        Route::get('/storage/test-connection', [App\Http\Controllers\SuperAdmin\StorageServerController::class, 'testConnection'])->name('storage.test-connection');
        Route::get('/storage/scan-garbage', [App\Http\Controllers\SuperAdmin\StorageServerController::class, 'scanGarbage'])->name('storage.scan-garbage');
        Route::post('/storage/purge-garbage', [App\Http\Controllers\SuperAdmin\StorageServerController::class, 'purgeGarbage'])->name('storage.purge-garbage');

        // School Admins Management (nested resource)
        Route::post('schools/{school}/admins/{admin}/direct-login', [App\Http\Controllers\SuperAdmin\ImpersonationController::class, 'loginAdmin'])->name('schools.admins.direct-login');
        Route::resource('schools.admins', App\Http\Controllers\SuperAdmin\SchoolAdminController::class);
        
        // School Devices Management (nested resource)
        Route::resource('schools.devices', App\Http\Controllers\SuperAdmin\SchoolDeviceController::class)->except(['create', 'show', 'edit']);


        // Announcements
        Route::resource('announcements', App\Http\Controllers\SuperAdmin\AnnouncementController::class)->except(['show']);

        // Packages (Subscriptions)
        Route::resource('packages', App\Http\Controllers\SuperAdmin\PackageController::class)->except(['show']);
        
        // Active Subscriptions per School
        Route::post('schools/{school}/subscriptions/quick-renew', [App\Http\Controllers\SuperAdmin\SchoolSubscriptionController::class, 'quickRenew'])->name('schools.subscriptions.quick-renew');
        Route::post('schools/{school}/subscriptions/{subscription}/confirm', [App\Http\Controllers\SuperAdmin\SchoolSubscriptionController::class, 'confirm'])->name('schools.subscriptions.confirm');
        Route::post('schools/{school}/subscriptions/{subscription}/send-receipt-wa', [App\Http\Controllers\SuperAdmin\SchoolSubscriptionController::class, 'sendReceiptWhatsApp'])->name('schools.subscriptions.send-receipt-wa');
        Route::resource('schools.subscriptions', App\Http\Controllers\SuperAdmin\SchoolSubscriptionController::class)->except(['show']);

        // Licenses (Self-Hosted)
        Route::patch('licenses/{license}/regenerate', [App\Http\Controllers\SuperAdmin\LicenseController::class, 'regenerate'])->name('licenses.regenerate');
        Route::patch('licenses/{license}/toggle-photo', [App\Http\Controllers\SuperAdmin\LicenseController::class, 'togglePhoto'])->name('licenses.toggle-photo');
        Route::patch('licenses/{license}/toggle-face', [App\Http\Controllers\SuperAdmin\LicenseController::class, 'toggleFace'])->name('licenses.toggle-face');
        Route::patch('licenses/{license}/toggle-dok-kbm', [App\Http\Controllers\SuperAdmin\LicenseController::class, 'toggleDokKbm'])->name('licenses.toggle-dok-kbm');
        Route::get('licenses/{license}/download-backup', [App\Http\Controllers\SuperAdmin\LicenseController::class, 'downloadBackup'])->name('licenses.download-backup');
        Route::resource('licenses', App\Http\Controllers\SuperAdmin\LicenseController::class)->only(['index', 'store', 'update', 'destroy']);

        // WhatsApp Devices Overview
        Route::get('/whatsapp-devices', [App\Http\Controllers\SuperAdmin\WhatsappDevicesController::class, 'index'])->name('whatsapp-devices.index');
        Route::get('/whatsapp-devices/{schoolId}/status', [App\Http\Controllers\SuperAdmin\WhatsappDevicesController::class, 'status'])->name('whatsapp-devices.status');

        // OTA Update Management
        Route::get('/ota', [App\Http\Controllers\SuperAdmin\OtaController::class, 'index'])->name('ota.index');
        Route::post('/ota/upload', [App\Http\Controllers\SuperAdmin\OtaController::class, 'upload'])->name('ota.upload');
        Route::delete('/ota/{filename}', [App\Http\Controllers\SuperAdmin\OtaController::class, 'destroy'])->name('ota.destroy');
    });
});


// Simulator RFID (Protected programmatically in controller)
Route::get('/simulator/rfid', [App\Http\Controllers\RfidSimulatorController::class, 'index'])->name('simulator.rfid');

Route::middleware('auth')->group(function () {
    // Common Routes (All Authenticated)
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/guru', [DashboardController::class, 'guruDashboard'])->name('dashboard.guru');
    Route::post('/dashboard/guru/quick-jurnal', [DashboardController::class, 'storeQuickJurnal'])->name('dashboard.guru.quick-jurnal');
    Route::get('/download/android-app', [DashboardController::class, 'downloadAndroidApp'])->name('download.android-app');
    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::get('/support', [App\Http\Controllers\SupportController::class, 'index'])->name('support.index');
    Route::get('/live', [App\Http\Controllers\LiveDashboardController::class, 'index'])->name('live.index');
    Route::get('/live/boxes', [App\Http\Controllers\LiveDashboardController::class, 'boxes'])->name('live.boxes');
    Route::get('/live/fullscreen', [App\Http\Controllers\LiveDashboardController::class, 'fullscreen'])->name('live.fullscreen');
    Route::get('/live/data', [App\Http\Controllers\LiveDashboardController::class, 'data'])->name('live.data');
    Route::get('/live/box-data', [App\Http\Controllers\LiveDashboardController::class, 'boxData'])->name('live.box-data');
    Route::post('/live/simulate-tap', [App\Http\Controllers\LiveDashboardController::class, 'simulateTap'])->name('live.simulate-tap');
    Route::get('/siswa/riwayat-kehadiran', [App\Http\Controllers\StudentAttendanceHistoryController::class, 'index'])->name('siswa.riwayat');
    Route::get('/siswa/tabungan', [App\Http\Controllers\TabunganController::class, 'myBook'])->name('tabungan.my');
    Route::get('/tabungan/buku-saya', [App\Http\Controllers\TabunganController::class, 'myBook']);

    // Data Siswa (Admin, Teacher, Wali Kelas, Waka Kurikulum)
    Route::middleware('role:admin,teacher,wali_kelas,waka_kurikulum')->group(function () {
        Route::get('siswa/export', [SiswaController::class, 'exportExcel'])->name('siswa.export');
        Route::delete('siswa/bulk-destroy', [SiswaController::class, 'bulkDestroy'])->name('siswa.bulk-destroy');
        Route::put('siswa/bulk-update-kelas', [SiswaController::class, 'bulkUpdateKelas'])->name('siswa.bulk-update-kelas');
        Route::match(['post', 'delete'], 'siswa/{id}/delete-face', [SiswaController::class, 'deleteFaceId'])->name('siswa.delete-face');
        Route::match(['post', 'delete'], 'siswa/{id}/delete-photo', [SiswaController::class, 'deletePhoto'])->name('siswa.delete-photo');
        Route::post('siswa/{id}/reset-password', [SiswaController::class, 'resetPasswordToBirthdate'])->name('siswa.reset-password');
        Route::resource('siswa', SiswaController::class)->except(['create', 'show', 'edit']);
    });

    // Master Data Sekolah (Admin)
    Route::middleware('role:admin,super_admin')->group(function () {
        Route::post('kelas/{id}/toggle-status', [KelasController::class, 'toggleStatus'])->name('kelas.toggle-status');
        Route::post('kelas/{id}/toggle-report', [KelasController::class, 'toggleReport'])->name('kelas.toggle-report');
        Route::put('kelas/bulk-update', [KelasController::class, 'bulkUpdate'])->name('kelas.bulk-update');
        Route::delete('kelas/bulk-destroy', [KelasController::class, 'bulkDestroy'])->name('kelas.bulk-destroy');
        Route::resource('jurusan', App\Http\Controllers\JurusanController::class)->except(['create', 'show', 'edit']);
        Route::resource('kelas', KelasController::class)->except(['create', 'show', 'edit']);
        Route::get('mapel/export', [App\Http\Controllers\MapelController::class, 'exportExcel'])->name('mapel.export');
        Route::resource('mapel', App\Http\Controllers\MapelController::class)->except(['create', 'show', 'edit']);
        Route::post('jam-pelajaran/{id}/toggle-status', [App\Http\Controllers\JamPelajaranController::class, 'toggleStatus'])->name('jam-pelajaran.toggle-status');
        Route::post('jam-pelajaran/generate-presets', [App\Http\Controllers\JamPelajaranController::class, 'generatePresets'])->name('jam-pelajaran.generate-presets');
        Route::put('jam-pelajaran/bulk-update', [App\Http\Controllers\JamPelajaranController::class, 'bulkUpdate'])->name('jam-pelajaran.bulk-update');
        Route::delete('jam-pelajaran/bulk-destroy', [App\Http\Controllers\JamPelajaranController::class, 'bulkDestroy'])->name('jam-pelajaran.bulk-destroy');
        Route::resource('jam-pelajaran', App\Http\Controllers\JamPelajaranController::class)->except(['create', 'show', 'edit']);
        Route::get('guru/export', [GuruController::class, 'exportExcel'])->name('guru.export');
        Route::resource('guru', GuruController::class)->except(['create', 'show', 'edit']);
        Route::patch('guru/{id}/toggle-bot-access', [GuruController::class, 'toggleBotAccess'])->name('guru.toggle-bot-access');
        Route::match(['post', 'delete'], 'guru/{id}/delete-face', [GuruController::class, 'deleteFaceId'])->name('guru.delete-face');
        Route::match(['post', 'delete'], 'guru/{id}/delete-photo', [GuruController::class, 'deletePhoto'])->name('guru.delete-photo');
    });

    // Absensi, Tabungan & Rekap Routes (Includes Bendahara, Wali Kelas & Waka Kurikulum)
    Route::middleware('role:admin,teacher,wali_kelas,waka_kurikulum,bendahara')->group(function () {
        // Jadwal Pembelajaran
        Route::get('jadwal-pelajaran/export', [App\Http\Controllers\JadwalPelajaranController::class, 'exportExcel'])->name('jadwal-pelajaran.export');
        Route::get('jadwal-pelajaran/download-template', [App\Http\Controllers\JadwalPelajaranController::class, 'downloadTemplate'])->name('jadwal-pelajaran.download-template');
        Route::post('jadwal-pelajaran/import', [App\Http\Controllers\JadwalPelajaranController::class, 'import'])->name('jadwal-pelajaran.import');
        Route::delete('jadwal-pelajaran/bulk-destroy', [App\Http\Controllers\JadwalPelajaranController::class, 'bulkDestroy'])->name('jadwal-pelajaran.bulk-destroy');
        Route::resource('jadwal-pelajaran', App\Http\Controllers\JadwalPelajaranController::class)->except(['create', 'show', 'edit']);

        // Absensi Siswa Per Jam Pelajaran & Jurnal KBM
        Route::get('/absensi-pelajaran', [App\Http\Controllers\AbsensiPelajaranController::class, 'index'])->name('absensi-pelajaran.index');
        Route::get('/absensi-pelajaran/{jadwal}/presensi', [App\Http\Controllers\AbsensiPelajaranController::class, 'presensi'])->name('absensi-pelajaran.presensi');
        Route::post('/absensi-pelajaran/{jadwal}/presensi', [App\Http\Controllers\AbsensiPelajaranController::class, 'storePresensi'])->name('absensi-pelajaran.store');
        Route::post('/absensi-pelajaran/{jadwal}/jurnal', [App\Http\Controllers\AbsensiPelajaranController::class, 'storeJurnalOnly'])->name('absensi-pelajaran.jurnal');
        Route::post('/absensi-pelajaran/update-single', [App\Http\Controllers\AbsensiPelajaranController::class, 'updateSingle'])->name('absensi-pelajaran.update-single');
        Route::post('/absensi-pelajaran/set-all', [App\Http\Controllers\AbsensiPelajaranController::class, 'setAllHadir'])->name('absensi-pelajaran.set-all');
        Route::get('/absensi-pelajaran-rekap', [App\Http\Controllers\AbsensiPelajaranController::class, 'rekap'])->name('absensi-pelajaran.rekap');
        Route::match(['get', 'post'], '/absensi-pelajaran/rekap/export', [App\Http\Controllers\AbsensiPelajaranController::class, 'rekapExport'])->name('absensi-pelajaran.rekap.export');
        Route::get('/absensi-pelajaran/rekap/pdf', [App\Http\Controllers\AbsensiPelajaranController::class, 'rekapPdf'])->name('absensi-pelajaran.rekap.pdf');
        Route::get('/absensi-pelajaran/rekap/{id}', [App\Http\Controllers\AbsensiPelajaranController::class, 'rekapShow'])->name('absensi-pelajaran.rekap.show');
        Route::get('/absensi-pelajaran/rekap/{id}/export-detail', [App\Http\Controllers\AbsensiPelajaranController::class, 'rekapExportDetail'])->name('absensi-pelajaran.rekap.export-detail');
        Route::get('/absensi-pelajaran/rekap/detail-siswa', [App\Http\Controllers\AbsensiPelajaranController::class, 'rekapDetailSiswa'])->name('absensi-pelajaran.rekap.detail-siswa');
        Route::get('/absensi-pelajaran/jurnal-kbm', [App\Http\Controllers\AbsensiPelajaranController::class, 'jurnalKbm'])->name('absensi-pelajaran.jurnal-kbm');
        Route::get('/absensi-pelajaran/jurnal-kbm/{id}', [App\Http\Controllers\AbsensiPelajaranController::class, 'jurnalKbmShow'])->name('absensi-pelajaran.jurnal-kbm.show');
        Route::get('/jurnal-kbm', [App\Http\Controllers\AbsensiPelajaranController::class, 'jurnalKbm'])->name('jurnal-kbm.index');
        Route::get('/jurnal-kbm/{id}', [App\Http\Controllers\AbsensiPelajaranController::class, 'jurnalKbmShow'])->name('jurnal-kbm.show');
        Route::get('/absensi-pelajaran/dokumentasi', [App\Http\Controllers\AbsensiPelajaranController::class, 'dokumentasi'])->name('absensi-pelajaran.dokumentasi');
        Route::get('/absensi-pelajaran/dokumentasi/{guru}', [App\Http\Controllers\AbsensiPelajaranController::class, 'dokumentasiGuru'])->name('absensi-pelajaran.dokumentasi.guru');
        Route::get('/absensi-pelajaran-dokumentasi', [App\Http\Controllers\AbsensiPelajaranController::class, 'dokumentasi']);

        // Absensi Sholat
        Route::get('/absensi-sholat', [App\Http\Controllers\AbsensiSholatController::class, 'index'])->name('absensi-sholat.index');
        Route::get('/absensi-sholat/rekap', [App\Http\Controllers\AbsensiSholatController::class, 'rekap'])->name('absensi-sholat.rekap');
        Route::get('/absensi-sholat/export-excel', [App\Http\Controllers\AbsensiSholatController::class, 'exportExcel'])->name('absensi-sholat.export-excel');
        Route::get('/absensi-sholat/export-pdf', [App\Http\Controllers\AbsensiSholatController::class, 'exportPdf'])->name('absensi-sholat.export-pdf');
        Route::delete('/absensi-sholat/{id}', [App\Http\Controllers\AbsensiSholatController::class, 'destroy'])->name('absensi-sholat.destroy');

        // Absensi
        Route::get('/absensi', [App\Http\Controllers\AttendanceController::class, 'index'])->name('absensi.index');
        Route::get('/absensi/scanner-usb', [App\Http\Controllers\AttendanceController::class, 'scannerUsbView'])->name('absensi.scanner-usb');
        Route::post('/absensi/scan-usb', [App\Http\Controllers\AttendanceController::class, 'scanUsbRfid'])->name('absensi.scan-usb');
        Route::get('/absensi/scanner-cache', [App\Http\Controllers\AttendanceController::class, 'getScannerCache'])->name('absensi.scanner-cache');
        Route::post('/absensi/sync-offline', [App\Http\Controllers\AttendanceController::class, 'syncOfflineScans'])->name('absensi.sync-offline');
        Route::get('/absensi/scanner-face', [App\Http\Controllers\AttendanceController::class, 'scannerFaceView'])->name('absensi.scanner-face');
        Route::get('/absensi/face-descriptors', [App\Http\Controllers\AttendanceController::class, 'getFaceDescriptors'])->name('absensi.face-descriptors');
        Route::post('/absensi/scan-face', [App\Http\Controllers\AttendanceController::class, 'scanFaceAttendance'])->name('absensi.scan-face');
        Route::post('/absensi/register-face-kiosk', [App\Http\Controllers\AttendanceController::class, 'registerFaceKiosk'])->name('absensi.register-face-kiosk');
        Route::get('/absensi/guru', [App\Http\Controllers\TeacherAttendanceReportController::class, 'index'])->name('absensi-guru.index');
        Route::post('/absensi/guru/store', [App\Http\Controllers\TeacherAttendanceReportController::class, 'store'])->name('absensi-guru.store');
        Route::delete('/absensi/guru/destroy', [App\Http\Controllers\TeacherAttendanceReportController::class, 'destroy'])->name('absensi-guru.destroy');
        Route::post('/absensi/update', [App\Http\Controllers\AttendanceController::class, 'update'])->name('absensi.update');
        Route::post('/absensi/bulk-update', [App\Http\Controllers\AttendanceController::class, 'bulkUpdate'])->name('absensi.bulkUpdate');
        Route::delete('/absensi/bulk-destroy', [App\Http\Controllers\AttendanceController::class, 'bulkDestroy'])->name('absensi.bulkDestroy');
        Route::delete('/absensi/destroy', [App\Http\Controllers\AttendanceController::class, 'destroy'])->name('absensi.destroy');

        // Pengajuan Izin & Sakit Siswa
        Route::get('/student-leaves', [App\Http\Controllers\StudentLeaveController::class, 'index'])->name('student-leaves.index');
        Route::post('/student-leaves', [App\Http\Controllers\StudentLeaveController::class, 'store'])->name('student-leaves.store');
        Route::post('/student-leaves/{id}/approve', [App\Http\Controllers\StudentLeaveController::class, 'approve'])->name('student-leaves.approve');
        Route::post('/student-leaves/{id}/reject', [App\Http\Controllers\StudentLeaveController::class, 'reject'])->name('student-leaves.reject');
        Route::delete('/student-leaves/{id}', [App\Http\Controllers\StudentLeaveController::class, 'destroy'])->name('student-leaves.destroy');

        // Catatan Pelanggaran Siswa & Penanganan BK
        Route::get('/pelanggaran', [App\Http\Controllers\PelanggaranController::class, 'index'])->name('pelanggaran.index');
        Route::get('/pelanggaran/penanganan', [App\Http\Controllers\PelanggaranController::class, 'penangananIndex'])->name('pelanggaran.penanganan.index');
        Route::get('/pelanggaran/penanganan/export-excel', [App\Http\Controllers\PelanggaranController::class, 'exportPenangananExcel'])->name('pelanggaran.penanganan.export-excel');
        Route::get('/pelanggaran/penanganan/student/{id}', [App\Http\Controllers\PelanggaranController::class, 'studentHistory'])->name('pelanggaran.penanganan.student-history');
        Route::get('/pelanggaran/rekap', [App\Http\Controllers\PelanggaranController::class, 'rekap'])->name('pelanggaran.rekap');
        Route::get('/pelanggaran/export-excel', [App\Http\Controllers\PelanggaranController::class, 'exportExcel'])->name('pelanggaran.export-excel');
        Route::get('/pelanggaran/export-pdf', [App\Http\Controllers\PelanggaranController::class, 'exportPdf'])->name('pelanggaran.export-pdf');
        Route::post('/pelanggaran', [App\Http\Controllers\PelanggaranController::class, 'store'])->name('pelanggaran.store');
        Route::put('/pelanggaran/{id}', [App\Http\Controllers\PelanggaranController::class, 'update'])->name('pelanggaran.update');
        Route::delete('/pelanggaran/{id}', [App\Http\Controllers\PelanggaranController::class, 'destroy'])->name('pelanggaran.destroy');
        Route::post('/pelanggaran/penanganan', [App\Http\Controllers\PelanggaranController::class, 'storePenangananDirect'])->name('pelanggaran.penanganan.storeDirect');
        Route::post('/pelanggaran/{id}/penanganan', [App\Http\Controllers\PelanggaranController::class, 'storePenanganan'])->name('pelanggaran.penanganan.store');
        Route::delete('/pelanggaran/penanganan/{id}', [App\Http\Controllers\PelanggaranController::class, 'destroyPenanganan'])->name('pelanggaran.penanganan.destroy');
        Route::post('/pelanggaran/kategori', [App\Http\Controllers\PelanggaranController::class, 'storeKategori'])->name('pelanggaran.kategori.store');
        Route::delete('/pelanggaran/kategori/{id}', [App\Http\Controllers\PelanggaranController::class, 'destroyKategori'])->name('pelanggaran.kategori.destroy');

        // Rekap Siswa
        Route::get('/rekap', [App\Http\Controllers\RekapController::class, 'index'])->name('rekap.index');
        Route::get('/rekap/export', [App\Http\Controllers\RekapController::class, 'export'])->name('rekap.export');
        Route::get('/rekap/pdf', [App\Http\Controllers\RekapController::class, 'printPdf'])->name('rekap.pdf');
        
        // Tabungan Siswa (Admin: Full CRUD & Loket Kasir RFID; Wali Kelas / Guru: Monitoring & Rekap)
        Route::get('/tabungan/kasir', [App\Http\Controllers\TabunganController::class, 'kasir'])->name('tabungan.kasir');
        Route::get('/tabungan', [App\Http\Controllers\TabunganController::class, 'index'])->name('tabungan.index');
        Route::get('/tabungan/scan-lookup', [App\Http\Controllers\TabunganController::class, 'scanLookup'])->name('tabungan.scan-lookup');
        Route::get('/tabungan/rekap', [App\Http\Controllers\TabunganController::class, 'rekap'])->name('tabungan.rekap');
        Route::get('/tabungan/export-excel', [App\Http\Controllers\TabunganController::class, 'exportExcel'])->name('tabungan.export-excel');
        Route::get('/tabungan/export-pdf', [App\Http\Controllers\TabunganController::class, 'exportPdf'])->name('tabungan.export-pdf');
        Route::get('/tabungan/siswa/{id}', [App\Http\Controllers\TabunganController::class, 'show'])->name('tabungan.show');
        Route::get('/tabungan/siswa/{id}/cetak-buku', [App\Http\Controllers\TabunganController::class, 'printStudentBookPdf'])->name('tabungan.print-book');
        Route::post('/tabungan', [App\Http\Controllers\TabunganController::class, 'store'])->name('tabungan.store');
        Route::delete('/tabungan/{id}', [App\Http\Controllers\TabunganController::class, 'destroy'])->name('tabungan.destroy');

        // Rekap Kelas
        Route::get('/rekap-kelas', [App\Http\Controllers\RekapKelasController::class, 'index'])->name('rekap-kelas.index');
        Route::get('/rekap-kelas/export', [App\Http\Controllers\RekapKelasController::class, 'export'])->name('rekap-kelas.export');
        Route::get('/rekap-kelas/pdf', [App\Http\Controllers\RekapKelasController::class, 'printPdf'])->name('rekap-kelas.pdf');

        Route::get('/rekap-guru', [App\Http\Controllers\RekapGuruController::class, 'index'])->name('rekap-guru.index');
        Route::get('/rekap-guru/export', [App\Http\Controllers\RekapGuruController::class, 'export'])->name('rekap-guru.export');
        Route::get('/rekap-guru/pdf', [App\Http\Controllers\RekapGuruController::class, 'printPdf'])->name('rekap-guru.pdf');
        Route::get('/rekap/{id}', [App\Http\Controllers\RekapController::class, 'show'])->name('rekap.show');
        Route::get('/rekap/{id}/export', [App\Http\Controllers\RekapController::class, 'exportDetail'])->name('rekap.exportDetail');
    });

    // Admin & Super Admin Routes
    Route::middleware('role:admin,super_admin')->group(function () {
        // Guru Import
        Route::post('/guru/import', [GuruController::class, 'import'])->name('guru.import');
        Route::get('/guru/template', [GuruController::class, 'downloadTemplate'])->name('guru.template');

        // Enrollement Actions (Sensitive)
        Route::post('/guru/{id}/enroll', [GuruController::class, 'enrollRequest']);
        Route::post('/guru/{id}/enroll-cancel', [GuruController::class, 'cancelEnroll']);
        Route::get('/guru/{id}/enroll-check', [GuruController::class, 'enrollCheck']);
        Route::post('/guru/{id}/delete-uid', [GuruController::class, 'deleteUid']);
        Route::post('/guru/{id}/save-uid', [GuruController::class, 'saveUid'])->name('guru.save-uid');

        Route::post('/guru/{id}/enroll-finger', [GuruController::class, 'enrollFingerRequest']);
        Route::post('/guru/{id}/enroll-finger-cancel', [GuruController::class, 'cancelFingerEnroll']);
        Route::get('/guru/{id}/enroll-finger-check', [GuruController::class, 'enrollFingerCheck']);
        Route::post('/guru/{id}/delete-finger', [GuruController::class, 'deleteFingerId']);

        Route::post('/siswa/import', [SiswaController::class, 'import'])->name('siswa.import');
        Route::post('/siswa/import-photos', [SiswaController::class, 'importPhotosZip'])->name('siswa.import-photos');
        Route::get('/siswa/template', [SiswaController::class, 'downloadTemplate'])->name('siswa.template');

        Route::post('/kelas/import', [KelasController::class, 'import'])->name('kelas.import');
        Route::get('/kelas/template', [KelasController::class, 'downloadTemplate'])->name('kelas.template');

        Route::post('/siswa/{id}/enroll', [SiswaController::class, 'enrollRequest']);
        Route::post('/siswa/{id}/enroll-cancel', [SiswaController::class, 'cancelEnroll']);
        Route::get('/siswa/{id}/enroll-check', [SiswaController::class, 'enrollCheck']);
        Route::post('/siswa/{id}/delete-uid', [SiswaController::class, 'deleteUid']);
        Route::post('/siswa/{id}/save-uid', [SiswaController::class, 'saveUid'])->name('siswa.save-uid');

        Route::post('/siswa/{id}/enroll-finger', [SiswaController::class, 'enrollFingerRequest']);
        Route::post('/siswa/{id}/enroll-finger-cancel', [SiswaController::class, 'cancelFingerEnroll']);
        Route::get('/siswa/{id}/enroll-finger-check', [SiswaController::class, 'enrollFingerCheck']);
        Route::post('/siswa/{id}/delete-finger', [SiswaController::class, 'deleteFingerId']);

        // Management
        Route::post('/devices/{id}/sync', [DeviceController::class, 'triggerSync'])->name('devices.sync');
        Route::resource('devices', DeviceController::class)->except(['create', 'show', 'edit']);
        Route::post('/jadwal/update-all', [App\Http\Controllers\JadwalController::class, 'updateAll'])->name('jadwal.update-all');
        Route::resource('jadwal', App\Http\Controllers\JadwalController::class)->except(['create', 'show', 'edit']);

        // Shifts & Plotting Jadwal Guru
        Route::patch('shifts/{id}/toggle-active', [App\Http\Controllers\ShiftController::class, 'toggleActive'])->name('shifts.toggle-active');
        Route::resource('shifts', App\Http\Controllers\ShiftController::class)->except(['create', 'show', 'edit']);
        Route::get('shifts-mapping', [App\Http\Controllers\GuruShiftMappingController::class, 'index'])->name('shifts.mapping');
        Route::post('shifts-mapping/assign', [App\Http\Controllers\GuruShiftMappingController::class, 'assignGurusToShift'])->name('shifts.mapping.assign');
        Route::post('shifts-mapping/add-guru', [App\Http\Controllers\GuruShiftMappingController::class, 'addGuruToShift'])->name('shifts.mapping.add-guru');
        Route::post('shifts-mapping/add-all', [App\Http\Controllers\GuruShiftMappingController::class, 'addAllGurusToShift'])->name('shifts.mapping.add-all');
        Route::post('shifts-mapping/remove-guru', [App\Http\Controllers\GuruShiftMappingController::class, 'removeGuruFromShift'])->name('shifts.mapping.remove');
        Route::post('shifts-mapping/bulk-unassigned', [App\Http\Controllers\GuruShiftMappingController::class, 'bulkAssignUnassigned'])->name('shifts.mapping.bulk-unassigned');

        // Kegiatan (Absensi Per Kegiatan)
        Route::get('kegiatan/absen', [App\Http\Controllers\KegiatanController::class, 'absen'])->name('kegiatan.absen');
        Route::post('kegiatan/absen/update', [App\Http\Controllers\KegiatanController::class, 'updateAttendance'])->name('kegiatan.absen.update');
        Route::post('kegiatan/absen/bulk', [App\Http\Controllers\KegiatanController::class, 'bulkUpdateAttendance'])->name('kegiatan.absen.bulk');
        Route::get('kegiatan/rekap', [App\Http\Controllers\KegiatanController::class, 'rekap'])->name('kegiatan.rekap');
        Route::get('kegiatan/rekap/export', [App\Http\Controllers\KegiatanController::class, 'exportRekap'])->name('kegiatan.rekap.export');
        Route::get('kegiatan/{id}/attendance', [App\Http\Controllers\KegiatanController::class, 'attendance'])->name('kegiatan.attendance');
        Route::resource('kegiatan', App\Http\Controllers\KegiatanController::class)->except(['create', 'show', 'edit']);


        // Setting
        Route::get('settings', [App\Http\Controllers\SettingsController::class, 'index'])->name('settings.index');
        Route::put('settings', [App\Http\Controllers\SettingsController::class, 'update'])->name('settings.update');
        Route::get('settings/telegram', [App\Http\Controllers\SettingsController::class, 'telegramIndex'])->name('settings.telegram');
        Route::put('settings/telegram', [App\Http\Controllers\SettingsController::class, 'telegramUpdate'])->name('settings.telegram.update');

        // Template Pesan Notifikasi
        Route::get('settings/templates', [App\Http\Controllers\TemplatePesanController::class, 'index'])->name('settings.templates.index');
        Route::post('settings/templates', [App\Http\Controllers\TemplatePesanController::class, 'store'])->name('settings.templates.store');
        Route::put('settings/templates/{template}', [App\Http\Controllers\TemplatePesanController::class, 'update'])->name('settings.templates.update');
        Route::post('settings/templates/{template}/toggle', [App\Http\Controllers\TemplatePesanController::class, 'toggle'])->name('settings.templates.toggle');
        Route::delete('settings/templates/{template}', [App\Http\Controllers\TemplatePesanController::class, 'destroy'])->name('settings.templates.destroy');
        Route::post('settings/templates/reset-category', [App\Http\Controllers\TemplatePesanController::class, 'resetCategory'])->name('settings.templates.resetCategory');
        Route::post('settings/templates/preview', [App\Http\Controllers\TemplatePesanController::class, 'preview'])->name('settings.templates.preview');

        // Subscription / Paket Langganan
        Route::get('subscription', [App\Http\Controllers\SubscriptionController::class, 'index'])->name('subscription.index');
        Route::post('subscription', [App\Http\Controllers\SubscriptionController::class, 'store'])->name('subscription.store');
        Route::get('subscription/status/{subscription}', [App\Http\Controllers\SubscriptionController::class, 'checkStatus'])->name('subscription.status');
        Route::post('subscription/cancel/{subscription}', [App\Http\Controllers\SubscriptionController::class, 'cancel'])->name('subscription.cancel');

        // Backup & Restore
        Route::get('/backup', [App\Http\Controllers\SchoolBackupController::class, 'index'])->name('backup.index');
        Route::get('/backup/download', [App\Http\Controllers\SchoolBackupController::class, 'download'])->name('backup.download');
        Route::post('/backup/restore', [App\Http\Controllers\SchoolBackupController::class, 'restore'])->name('backup.restore');

        // Schedule Broadcast
        Route::get('broadcast/schedule', [App\Http\Controllers\BroadcastController::class, 'createSchedule'])->name('broadcast.schedule.create');
        Route::post('broadcast/schedule', [App\Http\Controllers\BroadcastController::class, 'storeSchedule'])->name('broadcast.schedule.store');
        Route::delete('broadcast/schedule/{id}', [App\Http\Controllers\BroadcastController::class, 'destroySchedule'])->name('broadcast.schedule.destroy');

        // Gate Cards
        Route::resource('gate-cards', App\Http\Controllers\GateCardController::class)->except(['show']);
        Route::get('gate-cards/{gateCard}/request-enroll', [App\Http\Controllers\GateCardController::class, 'requestEnroll'])->name('gate-cards.request-enroll');
        Route::post('/gate-cards/{id}/enroll', [App\Http\Controllers\GateCardController::class, 'enrollRequest']);
        Route::post('/gate-cards/{id}/enroll-cancel', [App\Http\Controllers\GateCardController::class, 'cancelEnroll']);
        Route::get('/gate-cards/{id}/enroll-check', [App\Http\Controllers\GateCardController::class, 'enrollCheck']);
        Route::post('/gate-cards/{id}/delete-uid', [App\Http\Controllers\GateCardController::class, 'deleteUid']);

        Route::post('/gate-cards/{id}/enroll-finger', [App\Http\Controllers\GateCardController::class, 'enrollFingerRequest']);
        Route::post('/gate-cards/{id}/enroll-finger-cancel', [App\Http\Controllers\GateCardController::class, 'cancelFingerEnroll']);
        Route::get('/gate-cards/{id}/enroll-finger-check', [App\Http\Controllers\GateCardController::class, 'enrollFingerCheck']);
        Route::post('/gate-cards/{id}/delete-finger', [App\Http\Controllers\GateCardController::class, 'deleteFingerId']);

        // Backups
        // Update Sistem (Web Console & Updater)
        Route::get('/system/update', [App\Http\Controllers\SystemUpdateController::class, 'index'])->name('system.update');
        Route::get('/system/update/stream', [App\Http\Controllers\SystemUpdateController::class, 'stream'])->name('system.update.stream');

        // Backups
        Route::get('/backups', [App\Http\Controllers\BackupController::class, 'index'])->name('backups.index');
        Route::post('/backups', [App\Http\Controllers\BackupController::class, 'create'])->name('backups.create');
        Route::get('/backups/{filename}', [App\Http\Controllers\BackupController::class, 'download'])->name('backups.download');
        Route::delete('/backups/{filename}', [App\Http\Controllers\BackupController::class, 'delete'])->name('backups.delete');

        // Users
        Route::get('/users/export-pdf', [App\Http\Controllers\UserController::class, 'exportPdf'])->name('users.export-pdf');
        Route::post('/users/generate-guru', [App\Http\Controllers\UserController::class, 'generateGuruAccounts'])->name('users.generate-guru');
        Route::delete('/users/bulk-destroy', [App\Http\Controllers\UserController::class, 'bulkDestroy'])->name('users.bulk-destroy');
        Route::resource('users', App\Http\Controllers\UserController::class)->except(['show']);

        // WhatsApp Logs
        Route::get('/whatsapp-logs', [App\Http\Controllers\WhatsappLogController::class, 'index'])->name('whatsapp-logs.index');
        Route::get('/whatsapp-logs/delivery-detail', [App\Http\Controllers\WhatsappLogController::class, 'deliveryDetail'])->name('whatsapp-logs.delivery-detail');
        Route::post('/whatsapp-logs/send-reminder-single', [App\Http\Controllers\WhatsappLogController::class, 'sendSingleReminder'])->name('whatsapp-logs.send-reminder-single');
        Route::post('/whatsapp-logs/clear-pending', [App\Http\Controllers\WhatsappLogController::class, 'clearPending'])->name('whatsapp-logs.clear-pending');
        Route::post('/whatsapp-logs/clear-all', [App\Http\Controllers\WhatsappLogController::class, 'clearAll'])->name('whatsapp-logs.clear-all');

        // Telegram Logs
        Route::get('/telegram-logs', [App\Http\Controllers\TelegramLogController::class, 'index'])->name('telegram-logs.index');

        // API Logs
        Route::get('/api-logs', [App\Http\Controllers\ApiLogController::class, 'index'])->name('api-logs.index');

        // Broadcast Pesan (WhatsApp & Telegram)
        Route::get('/broadcast', [App\Http\Controllers\BroadcastController::class, 'index'])->name('broadcast.index');
        Route::post('/broadcast/send', [App\Http\Controllers\BroadcastController::class, 'send'])->name('broadcast.send');

        // WhatsApp Device View (Always accessible to render locked view or active view)
        Route::get('/whatsapp-device', [App\Http\Controllers\WhatsappDeviceController::class, 'index'])->name('whatsapp.device.index');

        // WhatsApp Features (Protected by wa_enabled check for actions/APIs)
        Route::middleware([\App\Http\Middleware\CheckWaFeature::class])->group(function () {

            // WA Groups Proxy
            Route::get('/api/whatsapp/groups', [App\Http\Controllers\Api\WhatsappController::class, 'getGroups'])->name('api.whatsapp.groups');

            // WhatsApp Device Actions & APIs
            Route::get('/whatsapp-device/status', [App\Http\Controllers\WhatsappDeviceController::class, 'status'])->name('whatsapp.device.status');
            Route::get('/whatsapp-device/check', [App\Http\Controllers\WhatsappDeviceController::class, 'check'])->name('whatsapp.device.check');
            Route::post('/whatsapp-device/login-with-code', [App\Http\Controllers\WhatsappDeviceController::class, 'loginWithCode'])->name('whatsapp.device.login-with-code');
            Route::post('/whatsapp-device/logout', [App\Http\Controllers\WhatsappDeviceController::class, 'logout'])->name('whatsapp.device.logout');
            Route::post('/whatsapp-device/reset', [App\Http\Controllers\WhatsappDeviceController::class, 'reset'])->name('whatsapp.device.reset');
            Route::post('/whatsapp-device/test', [App\Http\Controllers\WhatsappDeviceController::class, 'testMessage'])->name('whatsapp.device.test');
            Route::get('/whatsapp-device/qr-proxy', [App\Http\Controllers\WhatsappDeviceController::class, 'qrProxy'])->name('whatsapp.device.qr-proxy');
        });
    });
});


// Route::get('/', function () {
//     return redirect()->route('login');
// });

Route::get('/test-enroll-trigger', function () {
    $guru = \App\Models\Guru::first();
    if ($guru) {
        $guru->update(['enroll_status' => 'requested']);
        return "OK: " . $guru->nama . " requested";
    }
    return "No guru found";
});
