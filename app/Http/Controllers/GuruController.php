<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GuruController extends Controller
{
    public function index(Request $request)
    {
        $query = Guru::with(['defaultShift', 'user.faceData', 'faceData'])->orderBy('nama');

        // Filter by school_id for non-super admin users
        $schoolId = null;
        if (auth()->user() && !auth()->user()->isSuperAdmin()) {
            $schoolId = auth()->user()->school_id;
            $query->where('school_id', $schoolId);
        }

        // Search functionality
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('no_wa', 'like', "%{$search}%");
            });
        }

        $guru = $query->paginate(20)->withQueryString();
        // Fetch active devices for enrollment dropdowns
        $devicesQuery = \App\Models\Device::where('active', 1)
            ->whereIn('type', ['fingerprint', 'rfid_fingerprint'])
            ->orderBy('name');
        if ($schoolId) {
            $devicesQuery->where('school_id', $schoolId);
        }
        $devices = $devicesQuery->get();
        // Fetch active shifts for school
        $shiftsQuery = \App\Models\Shift::where('is_active', true);
        if ($schoolId) {
            $shiftsQuery->where('school_id', $schoolId);
        }
        $shifts = $shiftsQuery->orderBy('jam_masuk')->get();

        return view('guru.index', compact('guru', 'devices', 'shifts'));
    }

    public function store(Request $request)
    {
        $schoolId = auth()->user()->isSuperAdmin() ? null : auth()->user()->school_id;

        // Check teacher quota
        if ($schoolId) {
            $school = \App\Models\School::find($schoolId);
            if ($school && !$school->hasTeacherQuota()) {
                return back()->with('error', 'Gagal: Kuota guru/staff untuk sekolah ini sudah penuh (' . $school->teacher_limit . ' guru). Hubungi Super Admin untuk upgrade kuota.')->withInput();
            }
        }

        // Check global license quota for self_hosted
        $licenseService = app(\App\Services\LicenseService::class);
        if (!$licenseService->hasGlobalTeacherQuota()) {
            return back()->with('error', 'Gagal: Kuota global Guru/Karyawan dari Lisensi Anda telah penuh. Silakan upgrade lisensi Anda.')->withInput();
        }

        $request->validate([
            'nama' => 'required|string|max:100',
            'nip' => 'nullable|string|max:50',
            'default_shift_id' => 'nullable|exists:shifts,id',
            'tgl_lahir' => 'nullable|date',
            'no_wa' => [
                'required',
                'string',
                'max:25',
                'regex:/^(\+?[0-9][0-9\-\s]{7,18})$/',
                Rule::unique('guru')->where(fn($q) => $q->where('school_id', $schoolId))
            ],
            'uid_rfid' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('guru')->where(fn($q) => $q->where('school_id', $schoolId))
            ],
            'telegram_chat_id' => 'nullable|string|max:50',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $data = $request->all();
        $data['is_global_report'] = $request->has('is_global_report');
        $data['is_teacher_report'] = $request->has('is_teacher_report');
        if (isset($data['no_wa'])) {
            $data['no_wa'] = $this->normalizeWa($data['no_wa']);
        }
        if (empty($data['telegram_chat_id'])) {
            $data['telegram_chat_id'] = null;
        }
        $data['tgl_lahir'] = !empty($data['tgl_lahir']) ? \Carbon\Carbon::parse($data['tgl_lahir'])->format('Y-m-d') : null;
        $data['default_shift_id'] = $request->filled('default_shift_id') ? $request->default_shift_id : null;
        $data['uid_rfid'] = !empty($data['uid_rfid']) ? strtoupper(trim($data['uid_rfid'])) : null;

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->processAndStoreFoto($request->file('foto'));
        } else {
            unset($data['foto']);
        }

        // Add school_id from authenticated user
        if (auth()->user() && !auth()->user()->isSuperAdmin()) {
            $data['school_id'] = auth()->user()->school_id;
        }

        Guru::create($data);

        return redirect()->route('guru.index')->with('success', 'Guru berhasil ditambahkan.');
    }

    private function authorizeGuruAccess(Guru $guru): void
    {
        $user = auth()->user();
        if ($user && !$user->isSuperAdmin()) {
            if ((int)$guru->school_id !== (int)$user->school_id) {
                abort(403, 'Akses ditolak: Anda tidak memiliki akses ke data guru sekolah lain.');
            }
        }
    }

    public function update(Request $request, $guru)
    {
        $guruModel = Guru::findOrFail($guru);
        $this->authorizeGuruAccess($guruModel);
        $schoolId = auth()->user()->isSuperAdmin() ? null : auth()->user()->school_id;

        $request->validate([
            'nama' => 'required|string|max:100',
            'nip' => 'nullable|string|max:50',
            'default_shift_id' => 'nullable|exists:shifts,id',
            'tgl_lahir' => 'nullable|date',
            'no_wa' => [
                'required',
                'string',
                'max:25',
                'regex:/^(\+?[0-9][0-9\-\s]{7,18})$/',
                Rule::unique('guru')->ignore($guruModel->id)->where(fn($q) => $q->where('school_id', $schoolId))
            ],
            'uid_rfid' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('guru')->ignore($guruModel->id)->where(fn($q) => $q->where('school_id', $schoolId))
            ],
            'telegram_chat_id' => 'nullable|string|max:50',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $data = $request->all();
        $data['is_global_report'] = $request->has('is_global_report');
        $data['is_teacher_report'] = $request->has('is_teacher_report');
        if (isset($data['no_wa'])) {
            $data['no_wa'] = $this->normalizeWa($data['no_wa']);
        }
        if (!$request->has('telegram_chat_id')) {
            unset($data['telegram_chat_id']);
        } elseif (empty($data['telegram_chat_id'])) {
            $data['telegram_chat_id'] = null;
        }
        $data['tgl_lahir'] = !empty($data['tgl_lahir']) ? \Carbon\Carbon::parse($data['tgl_lahir'])->format('Y-m-d') : null;
        $data['default_shift_id'] = $request->filled('default_shift_id') ? $request->default_shift_id : null;
        $data['uid_rfid'] = !empty($data['uid_rfid']) ? strtoupper(trim($data['uid_rfid'])) : null;

        if ($request->hasFile('foto')) {
            if ($guruModel->foto) {
                Guru::deletePhotoFile($guruModel->foto);
            }
            $data['foto'] = $this->processAndStoreFoto($request->file('foto'));
        } elseif ($request->boolean('hapus_foto')) {
            if ($guruModel->foto) {
                Guru::deletePhotoFile($guruModel->foto);
            }
            $data['foto'] = null;
        } else {
            unset($data['foto']);
        }

        $guruModel->update($data);

        return redirect()->route('guru.index')->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy($guru)
    {
        $guruModel = Guru::findOrFail($guru);
        $this->authorizeGuruAccess($guruModel);

        if ($guruModel->foto) {
            Guru::deletePhotoFile($guruModel->foto);
        }

        $guruModel->delete();

        return redirect()->route('guru.index')->with('success', 'Guru berhasil dihapus.');
    }

    /**
     * Hapus / Reset data Face ID master guru.
     */
    public function deleteFaceId($id)
    {
        $guruModel = Guru::findOrFail($id);
        $this->authorizeGuruAccess($guruModel);

        $faceRecords = \App\Models\UserFaceData::where('guru_id', $guruModel->id)
            ->when($guruModel->user_id, function($q) use ($guruModel) {
                $q->orWhere('user_id', $guruModel->user_id);
            })
            ->get();

        foreach ($faceRecords as $face) {
            if (!empty($face->sample_photo_path)) {
                $filePath = storage_path('app/public/' . $face->sample_photo_path);
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }
            }
            $face->delete();
        }

        \App\Models\ApiLog::create([
            'school_id' => $guruModel->school_id,
            'api_key' => 'WEB_ADMIN',
            'action' => 'delete_face_id_guru',
            'uid' => $guruModel->nip ?: $guruModel->nama,
            'success' => true,
            'message' => "Hapus Face ID dewan guru: {$guruModel->nama} oleh " . (auth()->user()->full_name ?? auth()->user()->username),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent() ?? 'Web Dashboard',
            'created_at' => now(),
        ]);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'ok' => true,
                'success' => true,
                'message' => "Face ID guru {$guruModel->nama} berhasil dihapus/direset."
            ]);
        }

        return redirect()->back()->with('success', "Data Face ID guru {$guruModel->nama} berhasil dihapus/direset.");
    }

    /**
     * Hapus foto profil dewan guru.
     */
    public function deletePhoto($id)
    {
        $guruModel = Guru::findOrFail($id);
        $this->authorizeGuruAccess($guruModel);

        if ($guruModel->foto) {
            Guru::deletePhotoFile($guruModel->foto);
            $guruModel->update(['foto' => null]);
        }

        \App\Models\ApiLog::create([
            'school_id' => $guruModel->school_id,
            'api_key' => 'WEB_ADMIN',
            'action' => 'delete_photo_guru',
            'uid' => $guruModel->nip ?: $guruModel->nama,
            'success' => true,
            'message' => "Hapus foto profil dewan guru: {$guruModel->nama} oleh " . (auth()->user()->full_name ?? auth()->user()->username),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent() ?? 'Web Dashboard',
            'created_at' => now(),
        ]);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'ok' => true,
                'success' => true,
                'message' => "Foto profil guru {$guruModel->nama} berhasil dihapus."
            ]);
        }

        return redirect()->back()->with('success', "Foto profil guru {$guruModel->nama} berhasil dihapus.");
    }

    /**
     * Kompresi dan simpan foto guru (maks 600x800, JPEG 80%).
     */
    protected function processAndStoreFoto($file): string
    {
        $randomName = \Illuminate\Support\Str::random(40) . '.jpg';
        $destDir = storage_path('app/public/guru');
        $destinationPath = $destDir . DIRECTORY_SEPARATOR . $randomName;
        $dbValue = 'guru/' . $randomName;

        if (!file_exists($destDir)) {
            @mkdir($destDir, 0755, true);
        }

        if (extension_loaded('gd')) {
            try {
                $filePath = $file->getRealPath();
                $imageInfo = @getimagesize($filePath);

                if ($imageInfo) {
                    $mime = $imageInfo['mime'];
                    $src = match ($mime) {
                        'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($filePath),
                        'image/png' => @imagecreatefrompng($filePath),
                        'image/webp' => @imagecreatefromwebp($filePath),
                        default => null,
                    };

                    if ($src) {
                        if (function_exists('exif_read_data') && ($mime === 'image/jpeg' || $mime === 'image/jpg')) {
                            $exif = @exif_read_data($filePath);
                            if (!empty($exif['Orientation'])) {
                                $src = match ($exif['Orientation']) {
                                    3 => imagerotate($src, 180, 0),
                                    6 => imagerotate($src, -90, 0),
                                    8 => imagerotate($src, 90, 0),
                                    default => $src,
                                };
                            }
                        }

                        $origW = imagesx($src);
                        $origH = imagesy($src);

                        $maxW = 600;
                        $maxH = 800;

                        $ratio = min($maxW / $origW, $maxH / $origH, 1.0);
                        $targetW = (int) round($origW * $ratio);
                        $targetH = (int) round($origH * $ratio);

                        $dst = imagecreatetruecolor($targetW, $targetH);
                        $white = imagecolorallocate($dst, 255, 255, 255);
                        imagefill($dst, 0, 0, $white);

                        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
                        imagejpeg($dst, $destinationPath, 80);

                        imagedestroy($src);
                        imagedestroy($dst);

                        try {
                            $schoolId = auth()->user()?->school_id;
                            return app(\App\Services\R2StorageService::class)->uploadWithFallback($destinationPath, $schoolId, 'guru');
                        } catch (\Throwable $e) {
                            return $dbValue;
                        }
                    }
                }
            } catch (\Throwable $e) {
                \Log::warning('Gagal kompresi foto guru: ' . $e->getMessage());
            }
        }

        try {
            $schoolId = auth()->user()?->school_id;
            return app(\App\Services\R2StorageService::class)->uploadWithFallback($file, $schoolId, 'guru');
        } catch (\Throwable $e) {
            return $file->store('guru', 'public');
        }
    }

    /**
     * Toggle bot_access for a teacher (AJAX).
     * Admin sekolah bisa toggle, dibatasi oleh bot_user_limit dari superadmin.
     */
    public function toggleBotAccess(Request $request, $id)
    {
        $guru = Guru::findOrFail($id);

        // Pastikan admin hanya bisa atur guru sekolahnya sendiri
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $guru->school_id !== $user->school_id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $school = \App\Models\School::find($guru->school_id);

        // Jika akan diaktifkan, cek kuota bot
        // Jika akan diaktifkan, cek kuota bot
        if (!$guru->bot_access) {
            if ($school && !$school->hasBotQuota()) {
                $limit = $school->bot_user_limit;
                return response()->json(['success' => false, 'message' => "Kuota Bot WhatsApp sekolah penuh (Maks: $limit guru)."], 422);
            }

            // Check global license bot quota for self_hosted
            $licenseService = app(\App\Services\LicenseService::class);
            if (!$licenseService->hasGlobalBotQuota()) {
                return response()->json(['success' => false, 'message' => "Kuota global Bot WhatsApp dari Lisensi Anda penuh. Hubungi provider."], 422);
            }
        }

        $guru->bot_access = !$guru->bot_access;
        $guru->save();

        if (config('app.mode', 'hosted') === 'self_hosted') {
            $botCount = \App\Models\Guru::where('bot_access', true)->count();
            $licenseLimit = app(\App\Services\LicenseService::class)->validate()['max_bot_users'] ?? 0;
            $botLimit = $licenseLimit > 0 ? $licenseLimit : '∞';
        } else {
            $botCount = $school ? $school->botAccessCount() : '-';
            $botLimit = ($school && $school->bot_user_limit > 0) ? $school->bot_user_limit : '∞';
        }

        return response()->json([
            'success'    => true,
            'bot_access' => $guru->bot_access,
            'bot_count'  => $botCount,
            'bot_limit'  => $botLimit,
            'message'    => $guru->bot_access
                ? "{$guru->nama} sekarang bisa menggunakan bot WhatsApp. ({$botCount}/{$botLimit})"
                : "{$guru->nama} tidak lagi bisa menggunakan bot WhatsApp. ({$botCount}/{$botLimit})",
        ]);
    }

    // Enrollment Methods

    public function enrollRequest($id)
    {
        // Cancel others (Siswa & Guru) to ensure Single Active Request - SCOPED
        $guru = Guru::findOrFail($id);
        $this->authorizeGuruAccess($guru);
        $schoolId = $guru->school_id;

        \App\Models\Siswa::where('enroll_status', 'requested')
            ->where('school_id', $schoolId)
            ->update(['enroll_status' => 'none']);

        Guru::where('enroll_status', 'requested')
            ->where('school_id', $schoolId)
            ->where('id', '!=', $id) // exclude self just in case, though usually update is next
            ->update(['enroll_status' => 'none']);

        $guru->update(['enroll_status' => 'requested']);
        // Push notification removed for RFID as per user request
        return response()->json(['ok' => true]);
    }

    public function cancelEnroll($id)
    {
        $guru = Guru::findOrFail($id);
        $this->authorizeGuruAccess($guru);
        if ($guru->enroll_status === 'requested') {
            $guru->update(['enroll_status' => 'none']);
        }
        return response()->json(['ok' => true]);
    }

    public function enrollCheck($id)
    {
        $guru = Guru::findOrFail($id);
        $this->authorizeGuruAccess($guru);
        if ($guru->enroll_status === 'done' && $guru->uid_rfid) {
            return response()->json(['ok' => true, 'uid' => $guru->uid_rfid]);
        } elseif (str_starts_with($guru->enroll_status, 'error:')) {
            $errorMsg = substr($guru->enroll_status, 6);
            if ($errorMsg === 'UID Dipakai') {
                $errorMsg = 'Kartu sudah terdaftar di sistem.';
            }
            $guru->update(['enroll_status' => 'none']);
            return response()->json(['ok' => true, 'uid' => null, 'error' => $errorMsg]);
        }
        return response()->json(['ok' => true, 'uid' => null]);
    }

    public function deleteUid($id)
    {
        $guru = Guru::findOrFail($id);
        $this->authorizeGuruAccess($guru);
        $guru->update(['uid_rfid' => null, 'enroll_status' => 'none']);
        return response()->json(['ok' => true]);
    }

    public function saveUid(Request $request, $id)
    {
        $guru = Guru::findOrFail($id);
        $this->authorizeGuruAccess($guru);
        $schoolId = $guru->school_id;

        $request->validate([
            'uid' => [
                'required',
                'string',
                'max:50',
                Rule::unique('guru', 'uid_rfid')->ignore($guru->id)->where(fn($q) => $q->where('school_id', $schoolId)),
                Rule::unique('siswa', 'uid_rfid')->where(fn($q) => $q->where('school_id', $schoolId)),
            ]
        ], [
            'uid.unique' => 'Kartu RFID ini sudah terdaftar pada guru atau siswa lain di sekolah ini.'
        ]);

        $uid = strtoupper(trim($request->input('uid')));
        $guru->update(['uid_rfid' => $uid, 'enroll_status' => 'none']);

        return response()->json([
            'ok' => true,
            'success' => true,
            'uid' => $uid,
            'message' => 'UID RFID dewan guru berhasil disimpan.'
        ]);
    }

    // Fingerprint Enrollment Methods
    public function enrollFingerRequest(Request $request, $id)
    {
        $request->validate([
            'device_id' => 'required|exists:api_keys,id',
        ]);

        // Cancel others to ensure Single Active Request - SCOPED
        $guru = Guru::findOrFail($id);
        $schoolId = $guru->school_id;

        if (auth()->user() && !auth()->user()->isSuperAdmin()) {
            if ($guru->school_id !== auth()->user()->school_id) {
                return response()->json(['ok' => false, 'message' => 'Akses ditolak.'], 403);
            }
        }

        $device = \App\Models\Device::where('id', $request->device_id)
            ->where('school_id', $schoolId)
            ->first();

        if (!$device) {
            return response()->json(['ok' => false, 'message' => 'Device tidak valid untuk sekolah guru ini.'], 422);
        }

        \App\Models\Siswa::where('enroll_finger_status', 'requested')
            ->where('school_id', $schoolId)
            ->update(['enroll_finger_status' => 'none']);

        Guru::where('enroll_finger_status', 'requested')
            ->where('school_id', $schoolId)
            ->update(['enroll_finger_status' => 'none']);

        \App\Models\GateCard::where('enroll_finger_status', 'requested')
            ->where('school_id', $schoolId)
            ->update(['enroll_finger_status' => 'none']);

        $guru->update(['enroll_finger_status' => 'requested']);
        \Illuminate\Support\Facades\Cache::put('enroll_target_device_' . $schoolId, $device->id, now()->addMinutes(2));

        // --- Push Notification to Selected Device ---
        $lastLog = \App\Models\ApiLog::where('api_key', $device->api_key)
            ->whereNotNull('ip_address')
            ->orderBy('created_at', 'desc')
            ->first();

        if ($lastLog && $lastLog->ip_address) {
            \Illuminate\Support\Facades\Log::info("Pushing Enroll to ESP: {$lastLog->ip_address} for Guru ID: {$guru->id}");
            try {
                // Send Push to /enroll-finger or similar
                // Using query params to pass ID if needed, or just trigger mode
                \Illuminate\Support\Facades\Http::timeout(2)
                    ->get("http://{$lastLog->ip_address}/enroll-finger?id=" . $guru->id);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("Failed to push to ESP Finger at {$lastLog->ip_address}: " . $e->getMessage());
            }
        } else {
            \Illuminate\Support\Facades\Log::warning("No IP found for device: {$device->name}");
        }
        // --------------------------------------------

        return response()->json(['ok' => true]);
    }

    public function cancelFingerEnroll($id)
    {
        $guru = Guru::findOrFail($id);
        $this->authorizeGuruAccess($guru);
        \Illuminate\Support\Facades\Cache::forget('enroll_target_device_' . $guru->school_id);
        if ($guru->enroll_finger_status === 'requested') {
            $guru->update(['enroll_finger_status' => 'none']);
        }
        return response()->json(['ok' => true]);
    }

    public function enrollFingerCheck($id)
    {
        $guru = Guru::findOrFail($id);
        $this->authorizeGuruAccess($guru);

        if ($guru->enroll_finger_status === 'done' && $guru->id_finger) {
            \Illuminate\Support\Facades\Cache::forget('enroll_stage_' . $guru->school_id);
            \Illuminate\Support\Facades\Cache::forget('enroll_target_device_' . $guru->school_id);
            return response()->json(['ok' => true, 'id_finger' => $guru->id_finger, 'status' => 'done']);
        }

        if ($guru->enroll_finger_status === null) {
            \Illuminate\Support\Facades\Cache::forget('enroll_stage_' . $guru->school_id);
            \Illuminate\Support\Facades\Cache::forget('enroll_target_device_' . $guru->school_id);
            $lastLog = \App\Models\ApiLog::where('school_id', $guru->school_id)
                ->where('action', 'enroll_failed')
                ->where('created_at', '>=', now()->subSeconds(45))
                ->latest()
                ->first();
            $msg = $lastLog ? $lastLog->message : 'Pendaftaran sidik jari gagal / jari tidak cocok.';
            return response()->json(['ok' => false, 'status' => 'failed', 'message' => $msg]);
        }

        $stage = \Illuminate\Support\Facades\Cache::get('enroll_stage_' . $guru->school_id, 'touch_1');
        return response()->json(['ok' => true, 'id_finger' => null, 'status' => 'requested', 'stage' => $stage]);
    }

    public function deleteFingerId($id)
    {
        $guru = Guru::findOrFail($id);
        $this->authorizeGuruAccess($guru);
        $targetId = $guru->id_finger;

        // 1. Get all fingerprints
        $fingerprints = $guru->fingerprints()->with('device')->get();
        $fingerIds = $fingerprints->pluck('finger_id')->toArray();
        if ($targetId && !in_array($targetId, $fingerIds)) {
            $fingerIds[] = (int)$targetId;
        }

        $schoolDevices = \App\Models\Device::where('school_id', $guru->school_id)->get();

        foreach ($schoolDevices as $device) {
            foreach ($fingerIds as $fId) {
                // Set cache delete untuk di-poll oleh ESP8266
                \Illuminate\Support\Facades\Cache::put('delete_finger_' . $device->id, $fId, now()->addMinutes(15));
            }

            // HTTP Push jika IP tersedia
            $lastLog = \App\Models\ApiLog::where('api_key', $device->api_key)
                ->whereNotNull('ip_address')
                ->orderBy('created_at', 'desc')
                ->first();

            if ($lastLog && $lastLog->ip_address) {
                foreach ($fingerIds as $fId) {
                    try {
                        \Illuminate\Support\Facades\Http::timeout(2)
                            ->get("http://{$lastLog->ip_address}/delete-finger?id=" . $fId);
                    } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::warning("Failed to push delete to ESP {$lastLog->ip_address}: " . $e->getMessage());
                    }
                }
            }
        }

        // 2. Delete all fingerprints for this guru from DB
        $guru->fingerprints()->delete();

        // 3. Clear legacy columns
        $guru->update(['id_finger' => null, 'enroll_finger_status' => 'none']);

        return response()->json(['ok' => true]);
    }


    // Import Excel
    public function import(Request $request)
    {
        $request->validate([
            'fileExcel' => 'required|mimes:xlsx,xls,csv'
        ]);

        try {
            $file = $request->file('fileExcel');
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getPathname());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            $countSuccess = 0;
            $failures = [];
            $excelRowIndex = 0;
            $firstRow = true;
            $schoolId = auth()->user()->isSuperAdmin() ? null : auth()->user()->school_id;

            // Scope existing NIP and WA
            $existingNipsQuery = Guru::query();
            if ($schoolId) $existingNipsQuery->where('school_id', $schoolId);
            $existingNips = $existingNipsQuery->whereNotNull('nip')->pluck('nip')->map(fn($v) => trim((string)$v))->toArray();

            $existingWasQuery = Guru::query();
            if ($schoolId) $existingWasQuery->where('school_id', $schoolId);
            $existingWas = $existingWasQuery->whereNotNull('no_wa')->pluck('no_wa')->map(fn($v) => trim((string)$v))->toArray();

            foreach ($rows as $row) {
                $excelRowIndex++;
                if ($firstRow) {
                    $firstRow = false;
                    continue;
                }

                // Skip pure blank rows
                $hasContent = false;
                foreach ($row as $cell) {
                    if ($cell !== null && trim((string)$cell) !== '') {
                        $hasContent = true;
                        break;
                    }
                }
                if (!$hasContent) {
                    continue;
                }

                $nama = trim((string)($row[0] ?? ''));
                $nip = trim((string)($row[1] ?? ''));
                if ($nip === '') {
                    $nip = null;
                }

                $colC = isset($row[2]) ? trim((string)$row[2]) : '';
                $colD = isset($row[3]) ? trim((string)$row[3]) : '';

                $tglLahir = null;
                $wa = null;

                if ($colD !== '') {
                    // Format 4 Kolom: A=Nama, B=NIP, C=Tgl Lahir, D=No WA
                    if ($colC !== '') {
                        try {
                            $tglLahir = \Carbon\Carbon::parse($colC)->format('Y-m-d');
                        } catch (\Exception $e) {
                            $tglLahir = null;
                        }
                    }
                    $wa = $colD;
                } else {
                    // Format 3 Kolom: jika Col C adalah No WA
                    $cleanDigits = preg_replace('/[^0-9]/', '', $colC);
                    if (str_starts_with($cleanDigits, '08') || str_starts_with($cleanDigits, '628') || strlen($cleanDigits) >= 9) {
                        $wa = $colC;
                    } else {
                        try {
                            $tglLahir = \Carbon\Carbon::parse($colC)->format('Y-m-d');
                        } catch (\Exception $e) {
                            $tglLahir = null;
                        }
                    }
                }

                if ($nama === '') {
                    $failures[] = [
                        'row' => $excelRowIndex,
                        'nama' => '-',
                        'nip' => $nip ?: '-',
                        'reason' => 'Nama guru/karyawan (Kolom A) kosong.'
                    ];
                    continue;
                }

                $normalizedWa = $this->normalizeWa($wa);

                if (empty($wa) || empty($normalizedWa)) {
                    $failures[] = [
                        'row' => $excelRowIndex,
                        'nama' => $nama,
                        'nip' => $nip ?: '-',
                        'reason' => 'Nomor WhatsApp guru kosong atau format tidak sesuai.'
                    ];
                    continue;
                }

                if (strlen($normalizedWa) < 9 || strlen($normalizedWa) > 16) {
                    $failures[] = [
                        'row' => $excelRowIndex,
                        'nama' => $nama,
                        'nip' => $nip ?: '-',
                        'reason' => "Nomor WhatsApp '{$wa}' tidak valid (minimal 10 digit)."
                    ];
                    continue;
                }

                // Check duplicate by WA or NIP
                $isDuplicate = false;
                $dupReason = '';
                if ($nip && in_array($nip, $existingNips, true)) {
                    $isDuplicate = true;
                    $dupReason = "NIP '{$nip}' sudah terdaftar dalam sistem (duplikat).";
                } elseif ($normalizedWa && in_array($normalizedWa, $existingWas, true)) {
                    $isDuplicate = true;
                    $dupReason = "No. WA '{$normalizedWa}' sudah terdaftar pada guru lain (duplikat).";
                }

                if ($isDuplicate) {
                    $failures[] = [
                        'row' => $excelRowIndex,
                        'nama' => $nama,
                        'nip' => $nip ?: '-',
                        'reason' => $dupReason
                    ];
                    continue;
                }

                // Check quota before insert
                if ($schoolId) {
                    $school = $school ?? \App\Models\School::find($schoolId);
                    if ($school && !$school->hasTeacherQuota()) {
                        $failures[] = [
                            'row' => $excelRowIndex,
                            'nama' => $nama,
                            'nip' => $nip ?: '-',
                            'reason' => "Batas kuota guru/staff sekolah penuh ({$school->teacher_limit} guru)."
                        ];
                        break;
                    }
                }

                try {
                    Guru::create([
                        'nama'      => $nama,
                        'nip'       => $nip,
                        'tgl_lahir' => $tglLahir,
                        'no_wa'     => $normalizedWa,
                        'school_id' => $schoolId,
                    ]);

                    if ($nip) $existingNips[] = $nip;
                    if ($normalizedWa) $existingWas[] = $normalizedWa;
                    $countSuccess++;
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error("Import Guru Row Error (Baris {$excelRowIndex}, NIP: {$nip}): " . $e->getMessage());
                    $errMsg = $e->getMessage();
                    $failures[] = [
                        'row' => $excelRowIndex,
                        'nama' => $nama,
                        'nip' => $nip ?: '-',
                        'reason' => 'Error simpan database: ' . \Illuminate\Support\Str::limit($errMsg, 100)
                    ];
                }
            }

            $countSkip = count($failures);
            if ($countSuccess > 0 && $countSkip === 0) {
                $message = "Import berhasil! Seluruh {$countSuccess} data guru berhasil diimpor.";
                $status = 'success';
            } elseif ($countSuccess > 0 && $countSkip > 0) {
                $message = "Import selesai sebagian: {$countSuccess} berhasil, {$countSkip} dilewati/gagal.";
                $status = 'partial';
            } else {
                $message = "Import gagal: 0 guru berhasil diimpor, {$countSkip} data dilewati/gagal.";
                $status = 'failed';
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => $countSuccess > 0,
                    'status' => $status,
                    'count_success' => $countSuccess,
                    'count_skip' => $countSkip,
                    'message' => $message,
                    'errors' => $failures
                ]);
            }
            return redirect()->route('guru.index')
                ->with($countSuccess > 0 ? 'success' : 'error', $message)
                ->with('import_errors', $failures);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Import Guru Error: ' . $e->getMessage());
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'status' => 'failed', 'message' => 'Gagal membaca/memproses file Excel: ' . $e->getMessage(), 'errors' => []]);
            }
            return redirect()->route('guru.index')->with('error', 'Gagal import file: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Header
        $sheet->setCellValue('A1', 'Nama Lengkap');
        $sheet->setCellValue('B1', 'NIP (Opsional)');
        $sheet->setCellValue('C1', 'Tanggal Lahir (YYYY-MM-DD)');
        $sheet->setCellValue('D1', 'No WhatsApp (08xxx)');

        // Example
        $sheet->setCellValue('A2', 'Budi Santoso, S.Pd');
        $sheet->setCellValue('B2', '198001012005011001');
        $sheet->setCellValue('C2', '1985-07-15');
        $sheet->setCellValue('D2', '081234567890');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        $response = new \Symfony\Component\HttpFoundation\StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="Template_Import_Guru.xlsx"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    public function exportExcel(Request $request)
    {
        $user = auth()->user();
        $school = $user?->school;
        $labelKaryawan = $school?->employeeLabel() ?? 'Guru';
        $labelNip = $school?->nipLabel() ?? 'NIP';

        $query = Guru::with(['defaultShift', 'user'])->orderBy('nama');

        if ($user && !$user->isSuperAdmin()) {
            $query->where('school_id', $user->school_id);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('no_wa', 'like', "%{$search}%");
            });
        }

        $gurus = $query->get();

        $rows = [];
        foreach ($gurus as $idx => $g) {
            $rows[] = [
                $idx + 1,
                $g->nama,
                $g->nip ?: '-',
                $g->no_wa ?: '-',
                $g->user?->username ?: '-',
                $g->defaultShift?->nama_shift ?: '-',
                $g->tgl_lahir ? \Carbon\Carbon::parse($g->tgl_lahir)->format('d/m/Y') : '-',
                $g->uid_rfid ?: '-',
                $g->id_finger ?: '-',
            ];
        }

        $schoolName = $school?->name ?? 'SEKOLAH';
        $title = 'DATA ' . strtoupper($labelKaryawan) . ' - ' . strtoupper($schoolName);
        $subtitle = 'Tanggal Unduh: ' . now()->format('d/m/Y H:i') . ' | Total: ' . $gurus->count() . ' ' . $labelKaryawan;

        return app(\App\Services\ExcelExportService::class)->streamDownload(
            sheetTitle: 'Data ' . $labelKaryawan,
            title: $title,
            subtitle: $subtitle,
            headers: ['No', 'Nama Lengkap', $labelNip, 'No WhatsApp', 'Username Akun', 'Shift Default', 'Tanggal Lahir', 'UID RFID', 'ID Finger'],
            rows: $rows,
            fileName: 'Data_Guru_' . now()->format('Ymd_His') . '.xlsx',
            stringCols: [3, 4, 5, 7, 8, 9],
            centerCols: [1, 3, 4, 7, 8, 9]
        );
    }

    private function normalizeWa($wa)
    {
        if (!$wa)
            return null;
        return \App\Models\MessageQueue::normalizePhoneNumber($wa);
    }
}
