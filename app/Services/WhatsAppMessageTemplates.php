<?php

namespace App\Services;

use Carbon\Carbon;

class WhatsAppMessageTemplates
{
    /**
     * Salam pembuka yang bervariasi — deterministik per nama+tanggal.
     * Menggunakan custom template salam sekolah jika telah dikonfigurasi.
     */
    public static function randomGreeting(string $nama, bool $isParent = false, ?int $schoolId = null): string
    {
        if ($schoolId && $schoolId > 0) {
            try {
                $cat = $isParent ? 'greeting_ortu' : 'greeting_siswa';
                $customGreetings = \App\Models\NotificationTemplate::forSchool($schoolId, $cat)->pluck('content')->toArray();
                if (!empty($customGreetings)) {
                    $seed = abs(crc32($nama . date('Y-m-d'))) % count($customGreetings);
                    $chosen = $customGreetings[$seed];
                    return strtr($chosen, [
                        '{nama}'    => $nama,
                        '{tanggal}' => now()->format('d/m/Y'),
                    ]);
                }
            } catch (\Throwable $e) {
                // fallback to default
            }
        }

        $seed = crc32($nama . date('Y-m-d')) % 5;

        if ($isParent) {
            $greetings = [
                "Halo, Orang Tua/Wali dari *{$nama}*,",
                "Yth. Orang Tua/Wali *{$nama}*,",
                "Salam hormat, Orang Tua/Wali dari *{$nama}*,",
                "Kepada Orang Tua/Wali *{$nama}*,",
                "Halo, Bapak/Ibu wali dari *{$nama}*,",
            ];
        } else {
            $greetings = [
                "Halo, *{$nama}* 👋,",
                "Hai, *{$nama}*!",
                "Assalamu'alaikum, *{$nama}* 🌟,",
                "Halo *{$nama}*, semangat hari ini! 💪",
                "Selamat pagi/siang *{$nama}* 👋,",
            ];
        }

        return $greetings[abs($seed)];
    }

    /**
     * Kalimat penutup yang bervariasi — deterministik per nama+tanggal.
     * Menggunakan custom template penutup sekolah jika telah dikonfigurasi.
     */
    public static function randomClosing(string $nama, bool $isParent = false, ?int $schoolId = null): string
    {
        if ($schoolId && $schoolId > 0) {
            try {
                $cat = $isParent ? 'closing_ortu' : 'closing_siswa';
                $customClosings = \App\Models\NotificationTemplate::forSchool($schoolId, $cat)->pluck('content')->toArray();
                if (!empty($customClosings)) {
                    $seed = abs(crc32('closing_' . $nama . date('Y-m-d'))) % count($customClosings);
                    $chosen = $customClosings[$seed];
                    return strtr($chosen, [
                        '{nama}'    => $nama,
                        '{tanggal}' => now()->format('d/m/Y'),
                    ]);
                }
            } catch (\Throwable $e) {
                // fallback to default
            }
        }

        $seed = crc32('closing_' . $nama . date('Y-m-d')) % 5;

        if ($isParent) {
            $closings = [
                "_\n\nSilakan balas pesan ini singkat saja (contoh: *OK*) untuk konfirmasi Anda._",
                "_\n\nMohon berkenan membalas chat ini singkat saja (contoh: *OK*) sebagai tanda laporan telah dibaca._",
                "_\n\nHarap balas pesan singkat (contoh: *OK*) untuk memastikan laporan absensi anak Anda terkirim dengan baik._",
                "_\n\nSilakan ketik balas *OK* pada chat ini agar sistem mencatat tanda terima orang tua._",
                "_\n\nMohon balas pesan ini (contoh: *OK*) singkat saja untuk menjaga kelancaran saluran komunikasi absensi sekolah._",
            ];
        } else {
            $closings = [
                "_\n\nSilakan balas pesan ini singkat saja (contoh: *OK*) untuk konfirmasi Anda._",
                "_\n\nMohon balas chat ini (contoh: *OK*) sebagai tanda bahwa pemberitahuan ini telah dibaca._",
                "_\n\nHarap ketik balas *Diterima/OK* untuk memastikan pesan absensi Anda telah sampai._",
                "_\n\nSilakan balas pesan otomatis ini dengan ketikan singkat (contoh: *OK*)._",
                "_\n\nMohon berkenan membalas chat ini (contoh: *OK*) untuk verifikasi penerimaan pesan._",
            ];
        }

        return $closings[abs($seed)];
    }

    /**
     * Try to resolve a custom school template with multi-variation rotation.
     * Returns null if no active custom templates exist for this school and category.
     */
    public static function resolveCustomTemplate(?int $schoolId, string $category, array $variables, string $seedKey = ''): ?string
    {
        if (!$schoolId || $schoolId <= 0) {
            return null;
        }

        try {
            $templates = \App\Models\NotificationTemplate::forSchool($schoolId, $category)
                ->pluck('content')
                ->toArray();

            if (empty($templates)) {
                return null;
            }

            $count = count($templates);
            $nama = $variables['{nama}'] ?? '';
            $tgl = $variables['{tanggal}'] ?? date('Y-m-d');

            if ($count === 1) {
                $chosen = $templates[0];
            } else {
                $seed = abs(crc32(($seedKey ?: ($category . '_' . $nama)) . $tgl)) % $count;
                $chosen = $templates[$seed];
            }

            $isParent = str_contains($category, 'ortu') || str_contains($category, 'parent');

            // Auto-fill common placeholders if not supplied (with schoolId support)
            if (!isset($variables['{salam}'])) {
                $variables['{salam}'] = self::randomGreeting($nama, $isParent, $schoolId);
            }
            if (!isset($variables['{penutup}'])) {
                $variables['{penutup}'] = self::randomClosing($nama, $isParent, $schoolId);
            }
            if (!isset($variables['{tanggal}'])) {
                $variables['{tanggal}'] = now()->format('d/m/Y');
            }
            if (!isset($variables['{nama_sekolah}'])) {
                $school = \App\Models\School::find($schoolId);
                $variables['{nama_sekolah}'] = $school?->name ?? 'Sekolah';
            }
            if (!isset($variables['{alamat}']) || !isset($variables['{nis}'])) {
                $siswa = null;
                if (!empty($variables['{nis}']) && $variables['{nis}'] !== '-') {
                    $siswa = \App\Models\Siswa::where('school_id', $schoolId)->where('nis', $variables['{nis}'])->first();
                }
                if (!$siswa && !empty($nama)) {
                    $siswa = \App\Models\Siswa::where('school_id', $schoolId)->where('nama', $nama)->first();
                }
                if (!isset($variables['{alamat}'])) {
                    $variables['{alamat}'] = $siswa?->alamat ?? '-';
                }
                if (!isset($variables['{nis}'])) {
                    $variables['{nis}'] = $siswa?->nis ?? '-';
                }
            }

            return strtr($chosen, $variables);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Error resolving custom template for school {$schoolId}, cat {$category}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Check-in notification (Hadir, Izin, Sakit)
     */
    public static function checkIn(string $nama, string $jamMasuk, string $kelas, string $status = 'Hadir', ?int $schoolId = null): string
    {
        $tgl = now()->format('d/m/Y');
        $statusLower = strtolower($status);

        // Check custom templates first
        $category = 'checkin_siswa';
        if (str_contains($statusLower, 'sakit')) {
            $category = 'sakit_siswa';
        } elseif (str_contains($statusLower, 'izin')) {
            $category = 'izin_siswa';
        }

        $custom = self::resolveCustomTemplate($schoolId, $category, [
            '{nama}'      => $nama,
            '{jam_masuk}' => $jamMasuk,
            '{kelas}'     => $kelas,
            '{status}'    => $status,
            '{tanggal}'   => $tgl,
        ]);
        if ($custom !== null) {
            return $custom;
        }

        $greeting = self::randomGreeting($nama);
        $closing  = self::randomClosing($nama, isParent: false);
        $seed = crc32($nama . date('Y-m-d')) % 3;

        // Sakit template variations
        if (str_contains($statusLower, 'sakit')) {
            $options = [
                "🤒 *Pemberitahuan Sakit*\n\n{$greeting}\n\nStatus absensi Anda tercatat *Sakit* hari ini. Semoga lekas sembuh ya! ❤️\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n\n{$closing}",
                "🔔 *Konfirmasi Izin Sakit*\n\n{$greeting}\n\nTercatat tidak masuk sekolah hari ini karena *Sakit*. Istirahat yang cukup dan semoga cepat pulih! 🤲\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n\n{$closing}",
                "📋 *Catatan Sakit Harian*\n\n{$greeting}\n\nSistem memperbarui absensi Anda hari ini dengan keterangan *Sakit*.\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n\n{$closing}",
            ];
            return $options[abs($seed)];
        }

        // Izin template variations
        if (str_contains($statusLower, 'izin')) {
            $options = [
                "📝 *Pemberitahuan Izin*\n\n{$greeting}\n\nStatus absensi Anda tercatat *Izin* hari ini.\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n\n{$closing}",
                "🔔 *Konfirmasi Permohonan Izin*\n\n{$greeting}\n\nPengajuan izin sekolah Anda telah dikonfirmasi oleh sistem absensi.\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n📊 Status: Izin\n\n{$closing}",
                "📋 *Laporan Izin Harian*\n\n{$greeting}\n\nTercatat tidak masuk sekolah dengan keterangan *Izin*.\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n\n{$closing}",
            ];
            return $options[abs($seed)];
        }

        // Standard Hadir / Check-in variations
        $options = [
            "✅ *Konfirmasi Absen Masuk*\n\n{$greeting}\n\nTercatat masuk sekolah hari ini:\n📅 Tanggal  : {$tgl}\n🕐 Jam Masuk: {$jamMasuk}\n📊 Keterangan: {$status}\n🏫 Kelas    : {$kelas}\n\n{$closing}",
            "🔔 *Kehadiran Absensi Masuk*\n\n{$greeting}\n\nAnda telah sukses absen masuk sekolah pada pukul {$jamMasuk}.\n📅 Tanggal  : {$tgl}\n🏫 Kelas    : {$kelas}\n📊 Status   : {$status}\n\n{$closing}",
            "📝 *Catatan Masuk Harian*\n\n{$greeting}\n\nAbsensi masuk Anda telah masuk ke sistem.\n📅 Tanggal  : {$tgl}\n🕐 Pukul    : {$jamMasuk}\n🏫 Kelas    : {$kelas}\n📊 Status   : {$status}\n\n{$closing}"
        ];
        return $options[abs($seed)];
    }

    /**
     * Check-out notification
     */
    public static function checkOut(
        string $nama,
        string $jamMasuk,
        string $jamPulang,
        int $hours,
        int $minutes,
        string $authorizedBy,
        ?string $tanggal = null,
        ?int $schoolId = null
    ): string {
        $tgl = $tanggal ?? now()->format('d/m/Y');
        $durationText = "{$hours} jam {$minutes} menit";

        $custom = self::resolveCustomTemplate($schoolId, 'checkout_siswa', [
            '{nama}'         => $nama,
            '{jam_masuk}'    => $jamMasuk,
            '{jam_pulang}'   => $jamPulang,
            '{durasi}'       => $durationText,
            '{diotorisasi}'  => $authorizedBy,
            '{tanggal}'      => $tgl,
        ]);
        if ($custom !== null) {
            return $custom;
        }

        $greeting = self::randomGreeting($nama);
        $closing  = self::randomClosing($nama, isParent: false);
        $seed = crc32('checkout_' . $nama . $tgl) % 3;

        $options = [
            "🏠 *Notifikasi Absen Pulang*\n\n{$greeting}\n\nTercatat selesai pelajaran dan absen pulang:\n📅 Tanggal     : {$tgl}\n🕐 Jam Masuk   : {$jamMasuk}\n🕐 Jam Pulang  : {$jamPulang}\n⏱️ Durasi      : {$hours} jam {$minutes} menit\n👤 Diotorisasi : {$authorizedBy}\n\nHati-hati di jalan saat pulang ke rumah! 🏠\n\n{$closing}",
            "🚪 *Konfirmasi Absen Pulang*\n\n{$greeting}\n\nAnda telah absen keluar sekolah hari ini.\n📅 Tanggal     : {$tgl}\n🕐 Jam Pulang  : {$jamPulang}\n⏱️ Durasi      : {$hours} jam {$minutes} menit\n👤 Diotorisasi : {$authorizedBy}\n\nSemoga ilmu hari ini bermanfaat. Hati-hati di jalan! ✨\n\n{$closing}",
            "📋 *Catatan Absensi Keluar*\n\n{$greeting}\n\nAbsen pulang sekolah Anda telah berhasil terekam.\n📅 Tanggal     : {$tgl}\n🕐 Waktu       : {$jamPulang}\n⏱️ Total Durasi: {$hours} jam {$minutes} menit\n👤 Otorisasi   : {$authorizedBy}\n\nSampai jumpa besok di sekolah dengan semangat baru! 💪\n\n{$closing}"
        ];

        return $options[abs($seed)];
    }

    /**
     * Late check-in notification
     */
    public static function checkInLate(
        string $nama,
        string $jamMasuk,
        string $kelas,
        int $lateHours = 0,
        int $lateMinutes = 0,
        ?int $schoolId = null
    ): string {
        $tgl = now()->format('d/m/Y');
        if ($lateHours > 0 && $lateMinutes > 0) {
            $lateDuration = "{$lateHours} jam {$lateMinutes} menit";
        } elseif ($lateHours > 0) {
            $lateDuration = "{$lateHours} jam";
        } else {
            $lateDuration = "{$lateMinutes} menit";
        }

        $custom = self::resolveCustomTemplate($schoolId, 'late_siswa', [
            '{nama}'              => $nama,
            '{jam_masuk}'         => $jamMasuk,
            '{kelas}'             => $kelas,
            '{durasi_terlambat}'  => $lateDuration,
            '{status}'            => 'Terlambat',
            '{tanggal}'           => $tgl,
        ]);
        if ($custom !== null) {
            return $custom;
        }

        $greeting = self::randomGreeting($nama);
        $closing  = self::randomClosing($nama, isParent: false);
        $seed = crc32('late_' . $nama . $tgl) % 3;

        $options = [
            "⚠️ *Notifikasi Terlambat*\n\n{$greeting}\n\nAnda terdeteksi absen masuk pada pukul {$jamMasuk}.\n📅 Tanggal       : {$tgl}\n⏰ Keterlambatan : {$lateDuration}\n📊 Status        : Terlambat\n🏫 Kelas         : {$kelas}\n\nMohon lebih disiplin waktu kedepannya ya. 🙏\n\n{$closing}",
            "🔔 *Pemberitahuan Keterlambatan*\n\n{$greeting}\n\nAbsensi masuk Anda tercatat terlambat pada pukul {$jamMasuk}.\n📅 Tanggal       : {$tgl}\n⏰ Selisih Waktu : {$lateDuration}\n🏫 Kelas         : {$kelas}\n\nSilakan usahakan datang lebih awal di hari berikutnya. 💪\n\n{$closing}",
            "📋 *Catatan Terlambat Masuk*\n\n{$greeting}\n\nSistem mencatat Anda terlambat masuk sekolah hari ini.\n📅 Tanggal       : {$tgl}\n🕐 Waktu Scan    : {$jamMasuk}\n⏰ Durasi Telat  : {$lateDuration}\n🏫 Kelas         : {$kelas}\n\nMari tingkatkan kedisiplinan demi masa depan. 🙏\n\n{$closing}"
        ];

        return $options[abs($seed)];
    }

    /**
     * Check-in notification to parent
     */
    public static function checkInParent(string $nama, string $jamMasuk, string $kelas, string $status = 'Hadir', ?int $schoolId = null): string
    {
        $tgl = now()->format('d/m/Y');
        $statusLower = strtolower($status);

        $category = 'checkin_ortu';
        if (str_contains($statusLower, 'sakit')) {
            $category = 'sakit_ortu';
        } elseif (str_contains($statusLower, 'izin')) {
            $category = 'izin_ortu';
        }

        $custom = self::resolveCustomTemplate($schoolId, $category, [
            '{nama}'      => $nama,
            '{jam_masuk}' => $jamMasuk,
            '{kelas}'     => $kelas,
            '{status}'    => $status,
            '{tanggal}'   => $tgl,
        ]);
        if ($custom !== null) {
            return $custom;
        }

        $greeting = self::randomGreeting($nama, isParent: true);
        $closing  = self::randomClosing($nama, isParent: true);
        $seed = crc32('parent_in_' . $nama . $tgl) % 3;

        // Sakit template variations to parent
        if (str_contains($statusLower, 'sakit')) {
            $options = [
                "🤒 *Laporan Izin Sakit Anak*\n\n{$greeting}\n\nMenginfokan bahwa anak Anda tercatat tidak masuk sekolah hari ini karena *Sakit*. Semoga lekas sembuh dan lekas ceria kembali. 🤲\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n\n{$closing}",
                "🔔 *Pemberitahuan Siswa Sakit*\n\n{$greeting}\n\nPutra/putri Anda hari ini izin tidak masuk sekolah karena *Sakit*. Kami mendoakan semoga lekas pulih. ❤️\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n\n{$closing}",
                "📋 *Catatan Sakit Anak*\n\n{$greeting}\n\nSistem kehadiran mencatat status absen anak Anda hari ini adalah *Sakit*.\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n\n{$closing}",
            ];
            return $options[abs($seed)];
        }

        // Izin template variations to parent
        if (str_contains($statusLower, 'izin')) {
            $options = [
                "📝 *Laporan Izin Anak*\n\n{$greeting}\n\nMenginfokan bahwa anak Anda tercatat tidak masuk sekolah dengan keterangan *Izin*.\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n\n{$closing}",
                "🔔 *Pemberitahuan Izin Sekolah*\n\n{$greeting}\n\nPermohonan izin putra/putri Anda hari ini telah diterima dan dicatat dalam absensi.\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n\n{$closing}",
                "📋 *Catatan Izin Anak*\n\n{$greeting}\n\nSistem mencatat status kehadiran anak Anda hari ini adalah *Izin*.\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n\n{$closing}",
            ];
            return $options[abs($seed)];
        }

        // Standard Hadir check-in to parent
        $options = [
            "✅ *Laporan Absen Masuk Anak*\n\n{$greeting}\n\nAnak Anda telah tercatat hadir di sekolah.\n📅 Tanggal  : {$tgl}\n🕐 Jam Masuk: {$jamMasuk}\n📊 Status   : {$status}\n🏫 Kelas    : {$kelas}\n\n{$closing}",
            "🔔 *Kehadiran Sekolah Anak*\n\n{$greeting}\n\nMenginfokan bahwa anak Anda telah melakukan absen masuk pada pukul {$jamMasuk}.\n📅 Tanggal  : {$tgl}\n🏫 Kelas    : {$kelas}\n📊 Keterangan: {$status}\n\n{$closing}",
            "📋 *Catatan Kehadiran Anak*\n\n{$greeting}\n\nSistem mencatat putra/putri Anda tiba di sekolah dan absen masuk.\n📅 Tanggal  : {$tgl}\n🕐 Pukul    : {$jamMasuk}\n📊 Status   : {$status}\n🏫 Kelas    : {$kelas}\n\n{$closing}"
        ];

        return $options[abs($seed)];
    }

    /**
     * Late check-in notification to parent
     */
    public static function checkInLateParent(
        string $nama,
        string $jamMasuk,
        string $kelas,
        int $lateHours = 0,
        int $lateMinutes = 0,
        ?int $schoolId = null
    ): string {
        $tgl = now()->format('d/m/Y');
        if ($lateHours > 0 && $lateMinutes > 0) {
            $lateDuration = "{$lateHours} jam {$lateMinutes} menit";
        } elseif ($lateHours > 0) {
            $lateDuration = "{$lateHours} jam";
        } else {
            $lateDuration = "{$lateMinutes} menit";
        }

        $custom = self::resolveCustomTemplate($schoolId, 'late_ortu', [
            '{nama}'              => $nama,
            '{jam_masuk}'         => $jamMasuk,
            '{kelas}'             => $kelas,
            '{durasi_terlambat}'  => $lateDuration,
            '{status}'            => 'Terlambat',
            '{tanggal}'           => $tgl,
        ]);
        if ($custom !== null) {
            return $custom;
        }

        $greeting = self::randomGreeting($nama, isParent: true);
        $closing  = self::randomClosing($nama, isParent: true);
        $seed = crc32('parent_late_' . $nama . $tgl) % 3;

        $options = [
            "⚠️ *Notifikasi Terlambat Anak*\n\n{$greeting}\n\nAnak Anda telah tercatat hadir di sekolah, namun *terlambat*.\n📅 Tanggal       : {$tgl}\n🕐 Jam Masuk     : {$jamMasuk}\n⏰ Keterlambatan : {$lateDuration}\n📊 Status        : Terlambat\n🏫 Kelas         : {$kelas}\n\nMohon bantuannya untuk mengingatkan anak agar lebih disiplin. 🙏\n\n{$closing}",
            "🔔 *Laporan Keterlambatan Anak*\n\n{$greeting}\n\nPutra/putri Anda absen masuk sekolah pukul {$jamMasuk} dengan keterangan terlambat.\n📅 Tanggal       : {$tgl}\n⏰ Selisih Waktu : {$lateDuration}\n🏫 Kelas         : {$kelas}\n\nMohon kerjasamanya untuk memotivasi anak datang tepat waktu. Terima kasih. 🤝\n\n{$closing}",
            "📋 *Catatan Kehadiran Terlambat*\n\n{$greeting}\n\nMenginfokan bahwa anak Anda tiba di sekolah melebihi batas waktu.\n📅 Tanggal       : {$tgl}\n🕐 Jam Masuk     : {$jamMasuk}\n⏰ Durasi Telat  : {$lateDuration}\n🏫 Kelas         : {$kelas}\n\nHarap diingatkan kembali mengenai jam masuk sekolah. 🙏\n\n{$closing}"
        ];

        return $options[abs($seed)];
    }

    /**
     * Check-out notification to parent
     */
    public static function checkOutParent(
        string $nama,
        string $jamMasuk,
        string $jamPulang,
        int $hours,
        int $minutes,
        string $authorizedBy,
        ?string $tanggal = null,
        ?int $schoolId = null
    ): string {
        $tgl = $tanggal ?? now()->format('d/m/Y');
        $durationText = "{$hours} jam {$minutes} menit";

        $custom = self::resolveCustomTemplate($schoolId, 'checkout_ortu', [
            '{nama}'         => $nama,
            '{jam_masuk}'    => $jamMasuk,
            '{jam_pulang}'   => $jamPulang,
            '{durasi}'       => $durationText,
            '{diotorisasi}'  => $authorizedBy,
            '{tanggal}'      => $tgl,
        ]);
        if ($custom !== null) {
            return $custom;
        }

        $greeting = self::randomGreeting($nama, isParent: true);
        $closing  = self::randomClosing($nama, isParent: true);
        $seed = crc32('parent_out_' . $nama . $tgl) % 3;

        $options = [
            "🏠 *Notifikasi Absen Pulang Anak*\n\n{$greeting}\n\nAnak Anda telah tercatat pulang dari sekolah.\n📅 Tanggal     : {$tgl}\n🕐 Jam Masuk   : {$jamMasuk}\n🕐 Jam Pulang  : {$jamPulang}\n⏱️ Durasi      : {$hours} jam {$minutes} menit\n👤 Diotorisasi : {$authorizedBy}\n\n{$closing}",
            "🚪 *Laporan Absen Keluar Anak*\n\n{$greeting}\n\nPutra/putri Anda telah selesai melakukan scan absen pulang.\n📅 Tanggal     : {$tgl}\n🕐 Jam Pulang  : {$jamPulang}\n⏱️ Durasi      : {$hours} jam {$minutes} menit\n👤 Pengawas    : {$authorizedBy}\n\nSemoga anak Anda selamat sampai di rumah. 🤝\n\n{$closing}",
            "📋 *Catatan Kepulangan Anak*\n\n{$greeting}\n\nSistem mencatat anak Anda telah keluar dari gerbang sekolah.\n📅 Tanggal     : {$tgl}\n🕐 Jam Masuk   : {$jamMasuk}\n🕐 Jam Pulang  : {$jamPulang}\n⏱️ Total Durasi: {$hours} jam {$minutes} menit\n👤 Otorisasi   : {$authorizedBy}\n\n{$closing}"
        ];

        return $options[abs($seed)];
    }

    /**
     * Alpha (absent) notification to student
     */
    public static function alphaStudent(string $nama, string $kelas = '-', ?int $schoolId = null): string
    {
        $tgl = now()->format('d/m/Y');

        $custom = self::resolveCustomTemplate($schoolId, 'alpha_siswa', [
            '{nama}'    => $nama,
            '{kelas}'   => $kelas,
            '{status}'  => 'Alpha (Tidak Hadir)',
            '{tanggal}' => $tgl,
        ]);
        if ($custom !== null) {
            return $custom;
        }

        $greeting = self::randomGreeting($nama);
        $closing  = self::randomClosing($nama, isParent: false);
        $seed = crc32('alpha_' . $nama . $tgl) % 3;

        $options = [
            "❌ *Pemberitahuan Ketidakhadiran*\n\n{$greeting}\n\n📅 Tanggal: {$tgl}\n📊 Status: Alpha (Tidak Hadir)\n\nAnda tercatat tidak hadir hari ini tanpa keterangan.\nMohon segera konfirmasi ke wali kelas atau bagian kesiswaan.\n\n{$closing}",
            "🚨 *Laporan Absen - Tidak Hadir*\n\n{$greeting}\n\nHari ini Anda terdata tidak mengikuti KBM tanpa surat izin/keterangan.\n📅 Hari/Tanggal: {$tgl}\n📊 Status Kehadiran: Alpha (A)\n\nHarap serahkan surat keterangan dokter/orang tua ke wali kelas jika Anda berhalangan hadir. 📨\n\n{$closing}",
            "⚠️ *Catatan Ketidakhadiran Absensi*\n\n{$greeting}\n\nSistem mendeteksi Anda tidak melakukan absensi masuk hari ini.\n📅 Tanggal: {$tgl}\n📊 Keterangan: Tanpa Keterangan (Alpha)\n\nSegera hubungi pihak sekolah untuk konfirmasi kehadiran Anda. 🙏\n\n{$closing}"
        ];

        return $options[abs($seed)];
    }

    /**
     * Alpha (absent) notification to parent
     */
    public static function alphaParent(string $nama, string $kelas = '-', ?int $schoolId = null): string
    {
        $tgl = now()->format('d/m/Y');

        $custom = self::resolveCustomTemplate($schoolId, 'alpha_ortu', [
            '{nama}'    => $nama,
            '{kelas}'   => $kelas,
            '{status}'  => 'Alpha (Tidak Hadir)',
            '{tanggal}' => $tgl,
        ]);
        if ($custom !== null) {
            return $custom;
        }

        $greeting = self::randomGreeting($nama, isParent: true);
        $closing  = self::randomClosing($nama, isParent: true);
        $seed = crc32('parent_alpha_' . $nama . $tgl) % 3;

        $options = [
            "❌ *Pemberitahuan Ketidakhadiran Anak*\n\n{$greeting}\n\n📅 Tanggal: {$tgl}\n📊 Status: Alpha (Tidak Hadir)\n⚠️ Kelas: {$kelas}\n\nAnak Anda tercatat tidak hadir hari ini tanpa keterangan.\nMohon konfirmasi kepada wali kelas atau bagian kesiswaan.\n\n{$closing}",
            "🚨 *Laporan Anak Absen Tanpa Keterangan*\n\n{$greeting}\n\nPutra/putri Anda hari ini terdata tidak hadir di sekolah tanpa pemberitahuan.\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n📊 Status: Alpha (A)\n\nMohon segera konfirmasi ke wali kelas jika anak Anda sedang sakit atau berhalangan hadir. 🤝\n\n{$closing}",
            "⚠️ *Laporan Ketidakhadiran Sekolah*\n\n{$greeting}\n\nMenginfokan bahwa anak Anda tidak melakukan absensi masuk hingga batas waktu absen.\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n📊 Keterangan: Alpha\n\nMohon hubungi wali kelas jika terdapat kekeliruan data kehadiran anak. 🙏\n\n{$closing}"
        ];

        return $options[abs($seed)];
    }

    /**
     * Bolos (skipped checkout) notification to student
     */
    public static function bolosStudent(string $nama, string $kelas = '-', ?int $schoolId = null): string
    {
        $tgl = now()->format('d/m/Y');

        $custom = self::resolveCustomTemplate($schoolId, 'bolos_siswa', [
            '{nama}'    => $nama,
            '{kelas}'   => $kelas,
            '{status}'  => 'Bolos',
            '{tanggal}' => $tgl,
        ]);
        if ($custom !== null) {
            return $custom;
        }

        $greeting = self::randomGreeting($nama);
        $closing  = self::randomClosing($nama, isParent: false);
        $seed = crc32('bolos_' . $nama . $tgl) % 3;

        $options = [
            "🏃 *Pemberitahuan Indikasi Bolos*\n\n{$greeting}\n\n📅 Tanggal: {$tgl}\n📊 Status: Bolos (Tidak Absen Pulang)\n\nAnda tercatat sudah absen masuk, namun tidak melakukan absen pulang hingga batas waktu yang ditentukan.\nMohon segera konfirmasi ke wali kelas atau bagian kesiswaan jika Anda lupa melakukan absen pulang.\n\n{$closing}",
            "🚨 *Peringatan Ketidakhadiran Pulang*\n\n{$greeting}\n\nSistem mendeteksi bahwa Anda tidak melakukan absen pulang (check-out) hari ini.\n📅 Hari/Tanggal: {$tgl}\n📊 Status Kehadiran: Bolos (B)\n\nJika ini adalah kekeliruan (lupa tempel kartu), segera hubungi wali kelas Anda. 🙏\n\n{$closing}",
            "⚠️ *Catatan Tanpa Absen Keluar*\n\n{$greeting}\n\nStatus absensi Anda diubah menjadi Bolos karena tidak melakukan absen pulang.\n📅 Tanggal: {$tgl}\n📊 Keterangan: Bolos\n\nHarap disiplin untuk selalu menempelkan kartu saat pulang sekolah. 🤝\n\n{$closing}"
        ];

        return $options[abs($seed)];
    }

    /**
     * Bolos (skipped checkout) notification to parent
     */
    public static function bolosParent(string $nama, string $kelas = '-', ?int $schoolId = null): string
    {
        $tgl = now()->format('d/m/Y');

        $custom = self::resolveCustomTemplate($schoolId, 'bolos_ortu', [
            '{nama}'    => $nama,
            '{kelas}'   => $kelas,
            '{status}'  => 'Bolos',
            '{tanggal}' => $tgl,
        ]);
        if ($custom !== null) {
            return $custom;
        }

        $greeting = self::randomGreeting($nama, isParent: true);
        $closing  = self::randomClosing($nama, isParent: true);
        $seed = crc32('parent_bolos_' . $nama . $tgl) % 3;

        $options = [
            "🏃 *Pemberitahuan Indikasi Bolos Anak*\n\n{$greeting}\n\n📅 Tanggal: {$tgl}\n📊 Status: Bolos (Tidak Absen Pulang)\n⚠️ Kelas: {$kelas}\n\nAnak Anda tercatat sudah absen masuk hari ini, namun tidak melakukan absen pulang hingga batas waktu yang ditentukan.\nMohon konfirmasi kepada anak Anda atau wali kelas terkait hal ini.\n\n{$closing}",
            "🚨 *Laporan Anak Tidak Absen Pulang*\n\n{$greeting}\n\nPutra/putri Anda terdeteksi tidak menempelkan kartu absen saat jam kepulangan.\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n📊 Status: Bolos (B)\n\nMohon kerjasamanya untuk menanyakan keberadaan anak Anda saat ini. Terima kasih. 🤝\n\n{$closing}",
            "⚠️ *Laporan Indikasi Bolos Kehadiran*\n\n{$greeting}\n\nSistem mencatat anak Anda memiliki riwayat masuk tapi tidak memiliki riwayat absen keluar.\n📅 Tanggal: {$tgl}\n🏫 Kelas: {$kelas}\n📊 Status: Bolos\n\nMohon lakukan klarifikasi kepada pihak sekolah jika terdapat kendala kartu/alat scan. 🙏\n\n{$closing}"
        ];

        return $options[abs($seed)];
    }

    /**
     * Daily report for class group
     */
    public static function dailyReportClass(
        string $namaKelas,
        int $masuk,
        int $tidakMasuk,
        array $absentByStatus
    ): string {
        $msg = "📊 *Laporan Absensi Kelas {$namaKelas}*\n";
        $msg .= "📅 Tanggal: " . now()->format('d/m/Y') . "\n";
        $msg .= str_repeat("─", 30) . "\n";
        $msg .= "✅ Siswa Masuk: {$masuk}\n";

        $terlambat = isset($absentByStatus['T']) ? count($absentByStatus['T']) : 0;
        if ($terlambat > 0) {
            $msg .= "⚠️ Siswa Terlambat: {$terlambat}\n";
        }

        $msg .= "❌ Siswa Tidak Masuk: {$tidakMasuk}\n";
        $msg .= str_repeat("─", 30) . "\n\n";

        if ($tidakMasuk > 0 || $terlambat > 0) {
            $statusLabels = [
                'T' => '⚠️ Terlambat',
                'A' => '❌ Alpha',
                'I' => '📝 Izin',
                'S' => '🤒 Sakit',
                'B' => '🏃 Bolos'
            ];

            foreach (['T', 'A', 'I', 'S', 'B'] as $status) {
                if (empty($absentByStatus[$status])) {
                    continue;
                }

                $count = count($absentByStatus[$status]);
                $msg .= "*{$statusLabels[$status]}* ({$count} siswa)\n";
                foreach ($absentByStatus[$status] as $nama) {
                    $msg .= "  • {$nama}\n";
                }
                $msg .= "\n";
            }
        } else {
            $msg .= "🎉 *Nihil (Semua Masuk)*\n\n";
        }

        $msg .= "_Generated by System_";
        return $msg;
    }

    /**
     * Daily report for homeroom teacher (wali kelas)
     */
    public static function dailyReportWaliKelas(
        string $namaKelas,
        string $namaWali,
        int $masuk,
        int $tidakMasuk,
        array $listAbsen,
        array $listTerlambat = [],
        array $listKegiatan = []
    ): string {
        $msg = "📊 *Laporan Absensi Kelas {$namaKelas}*\n";
        $msg .= "👤 Wali Kelas: {$namaWali}\n";
        $msg .= "📅 Tanggal: " . now()->format('d/m/Y') . "\n";
        $msg .= "---------------------------\n";
        $msg .= "✅ Hadir: {$masuk}\n";
        $terlambat = count($listTerlambat);
        if ($terlambat > 0) {
            $msg .= "⚠️ Terlambat: {$terlambat}\n";
        }
        $msg .= "❌ Tidak Hadir: {$tidakMasuk}\n";
        $msg .= "---------------------------\n";

        if (!empty($listKegiatan)) {
            $msg .= "🎯 *Rekap Kehadiran Kegiatan Hari Ini:*\n";
            foreach ($listKegiatan as $keg) {
                $detailStr = "{$keg['hadir']} Hadir";
                if (!empty($keg['izin'])) $detailStr .= ", {$keg['izin']} Izin";
                if (!empty($keg['sakit'])) $detailStr .= ", {$keg['sakit']} Sakit";
                $msg .= "• *{$keg['nama']}*: {$detailStr}\n";
            }
            $msg .= "---------------------------\n";
        }

        if ($terlambat > 0) {
            $msg .= "*Detail Terlambat:*\n";
            foreach ($listTerlambat as $item) {
                $msg .= "- {$item}\n";
            }
            $msg .= "\n";
        }

        if ($tidakMasuk > 0) {
            $msg .= "*Detail Tidak Hadir:*\n";
            foreach ($listAbsen as $item) {
                $msg .= "- {$item}\n";
            }
        }

        if ($tidakMasuk == 0 && $terlambat == 0) {
            $msg .= "🎉 *Nihil (Semua Masuk Tepat Waktu)*\n";
        }

        $msg .= "\n_Generated by System_";
        return $msg;
    }

    /**
     * Global daily report (all classes)
     */
    public static function dailyReportGlobal(
        int $totalMasuk,
        int $totalTidakMasuk,
        array $absentByStatus,
        array $statsByJurusan = [],
        array $listKegiatan = [],
        array $rekapGuru = []
    ): string {
        $msg = "📊 *Laporan Absensi Harian*\n";
        $msg .= "📅 Tanggal: " . now()->format('d/m/Y') . "\n";
        $msg .= str_repeat("─", 30) . "\n";
        $msg .= "✅ Siswa Masuk: {$totalMasuk}\n";
        $totalTerlambat = isset($absentByStatus['T']) ? count($absentByStatus['T']) : 0;
        if ($totalTerlambat > 0) {
            $msg .= "⚠️ Siswa Terlambat: {$totalTerlambat}\n";
        }
        $msg .= "❌ Siswa Tidak Masuk: {$totalTidakMasuk}\n";
        $msg .= str_repeat("─", 30) . "\n\n";

        if (!empty($rekapGuru) && !empty($rekapGuru['total'])) {
            $msg .= "👨‍🏫 *Rekap Kehadiran Guru & Karyawan:*\n";
            $msg .= "• Total Guru/Staf : {$rekapGuru['total']}\n";
            $msg .= "• Hadir           : {$rekapGuru['hadir']} (Tepat: {$rekapGuru['tepat_waktu']}, Telat: {$rekapGuru['terlambat']})\n";
            
            $tidakHadirGuru = [];
            if (!empty($rekapGuru['izin'])) $tidakHadirGuru[] = "Izin: {$rekapGuru['izin']}";
            if (!empty($rekapGuru['sakit'])) $tidakHadirGuru[] = "Sakit: {$rekapGuru['sakit']}";
            if (!empty($rekapGuru['alpha'])) $tidakHadirGuru[] = "Alpha: {$rekapGuru['alpha']}";
            if (!empty($rekapGuru['belum_absen'])) $tidakHadirGuru[] = "Belum Absen: {$rekapGuru['belum_absen']}";
            
            if (!empty($tidakHadirGuru)) {
                $msg .= "• Belum/Tidak Hadir: " . implode(' | ', $tidakHadirGuru) . "\n";
            }
            
            if (!empty($rekapGuru['list_terlambat'])) {
                $msg .= "\n⚠️ *Guru/Staf Terlambat:*\n";
                foreach ($rekapGuru['list_terlambat'] as $lt) {
                    $jamStr = $lt['jam_masuk'] ?? '-';
                    $menitStr = !empty($lt['menit']) ? "+{$lt['menit']}m" : "Telat";
                    $shiftStr = !empty($lt['shift']) && $lt['shift'] !== '-' ? " ({$lt['shift']})" : '';
                    $msg .= "  • {$lt['nama']}: {$jamStr} [{$menitStr}]{$shiftStr}\n";
                }
            }

            $listTidakHadirDetail = [];
            if (!empty($rekapGuru['list_izin'])) {
                $listTidakHadirDetail[] = "  • Izin: " . implode(', ', $rekapGuru['list_izin']);
            }
            if (!empty($rekapGuru['list_sakit'])) {
                $listTidakHadirDetail[] = "  • Sakit: " . implode(', ', $rekapGuru['list_sakit']);
            }
            if (!empty($rekapGuru['list_alpha'])) {
                $listTidakHadirDetail[] = "  • Alpha: " . implode(', ', $rekapGuru['list_alpha']);
            }
            if (!empty($rekapGuru['list_belum_absen']) && count($rekapGuru['list_belum_absen']) <= 10) {
                $listTidakHadirDetail[] = "  • Belum Absen: " . implode(', ', $rekapGuru['list_belum_absen']);
            } elseif (!empty($rekapGuru['list_belum_absen'])) {
                $listTidakHadirDetail[] = "  • Belum Absen: " . count($rekapGuru['list_belum_absen']) . " orang";
            }

            if (!empty($listTidakHadirDetail)) {
                $msg .= "\n📋 *Keterangan Guru/Staf:*\n" . implode("\n", $listTidakHadirDetail) . "\n";
            }

            $msg .= str_repeat("─", 30) . "\n\n";
        }

        if (!empty($listKegiatan)) {
            $msg .= "🎯 *Rekap Kehadiran Kegiatan Hari Ini:*\n";
            foreach ($listKegiatan as $keg) {
                $detailStr = "{$keg['hadir']} Hadir";
                if (!empty($keg['izin'])) $detailStr .= ", {$keg['izin']} Izin";
                if (!empty($keg['sakit'])) $detailStr .= ", {$keg['sakit']} Sakit";
                $msg .= "• *{$keg['nama']}*: {$detailStr}\n";
            }
            $msg .= str_repeat("─", 30) . "\n\n";
        }

        if ($totalTidakMasuk > 0 || $totalTerlambat > 0) {
            $statusLabels = [
                'T' => '⚠️ Terlambat',
                'A' => '❌ Alpha',
                'I' => '📝 Izin',
                'S' => '🤒 Sakit',
                'B' => '🏃 Bolos'
            ];

            foreach (['T', 'A', 'I', 'S', 'B'] as $status) {
                if (empty($absentByStatus[$status])) {
                    continue;
                }

                $count = count($absentByStatus[$status]);
                $msg .= "*{$statusLabels[$status]}*: {$count} siswa\n";
            }
        } else {
            $msg .= "🎉 *Nihil (Semua Siswa Masuk)*\n";
        }

        if (!empty($statsByJurusan)) {
            $msg .= "------\n";
            foreach ($statsByJurusan as $jurusan => $kelasData) {
                $msg .= "*Jurusan {$jurusan}*\n";
                foreach ($kelasData as $kelas => $stats) {
                    $msg .= "{$kelas}\n";
                    $msg .= "Total Siswa : {$stats['total']}\n";
                    $msg .= "Hadir : {$stats['H']}\n";
                    $msg .= "Terlambat: {$stats['T']}\n";
                    $msg .= "Alpha : {$stats['A']}\n";
                    $msg .= "Sakit : {$stats['S']}\n";
                    $msg .= "Izin : {$stats['I']}\n";
                    $msg .= "Bolos : {$stats['B']}\n\n";
                }
            }
        }

        $msg .= "Generated by System\n\n";

        return $msg;
    }

    /**
     * Final absence report (after daily processing)
     */
    public static function finalAbsenceReport(
        int $totalPresent,
        int $totalAbsent,
        iterable $absentStudentsGrouped
    ): string {
        $msg = "📋 *LAPORAN FINAL ABSENSI*\n";
        $msg .= "📅 Tanggal: " . now()->format('d/m/Y') . "\n";
        $msg .= str_repeat("─", 30) . "\n";
        $msg .= "✅ Siswa Hadir: *{$totalPresent}*\n";
        $terlambat = isset($absentStudentsGrouped['T']) ? count($absentStudentsGrouped['T']) : 0;
        if ($terlambat > 0) {
            $msg .= "⚠️ Siswa Terlambat: *{$terlambat}*\n";
        }
        $msg .= "❌ Siswa Tidak Hadir: *{$totalAbsent}*\n";
        $msg .= str_repeat("─", 30) . "\n\n";

        $statusLabels = [
            'T' => '⚠️ Terlambat',
            'A' => '❌ Alpha',
            'B' => '🏃 Bolos (Tidak Absen Pulang)',
            'I' => '📝 Izin',
            'S' => '🤒 Sakit'
        ];

        $hasDetails = false;
        foreach (['T', 'A', 'B', 'I', 'S'] as $status) {
            if (!isset($absentStudentsGrouped[$status])) {
                continue;
            }

            $students = $absentStudentsGrouped[$status];
            $count = is_countable($students) ? count($students) : iterator_count($students);
            if ($count > 0) {
                $hasDetails = true;
                $msg .= "*{$statusLabels[$status]}* ({$count} siswa)\n";
                foreach ($students as $att) {
                    $kelas = $att->student->kelas->nama_kelas ?? '-';
                    $msg .= "  • {$att->student->nama} ({$kelas})\n";
                }
                $msg .= "\n";
            }
        }

        if (!$hasDetails) {
            $msg .= "🎉 *Nihil (Semua Hadir)*\n\n";
        }

        $msg .= str_repeat("─", 30) . "\n";
        $msg .= "\n_Laporan otomatis setelah proses harian_";

        return $msg;
    }

    /**
     * Final absence report global (after daily processing)
     */
    public static function finalAbsenceReportGlobal(
        int $totalPresent,
        int $totalAbsent,
        iterable $absentStudentsGrouped,
        array $statsByJurusan = [],
        array $rekapGuru = []
    ): string {
        $msg = "📋 *LAPORAN FINAL ABSENSI*\n";
        $msg .= "📅 Tanggal: " . now()->format('d/m/Y') . "\n";
        $msg .= str_repeat("─", 30) . "\n";
        $msg .= "✅ Siswa Hadir: *{$totalPresent}*\n";
        $terlambat = isset($absentStudentsGrouped['T']) ? count($absentStudentsGrouped['T']) : 0;
        if ($terlambat > 0) {
            $msg .= "⚠️ Siswa Terlambat: *{$terlambat}*\n";
        }
        $msg .= "❌ Siswa Tidak Hadir: *{$totalAbsent}*\n";
        $msg .= str_repeat("─", 30) . "\n\n";

        if (!empty($rekapGuru) && !empty($rekapGuru['total'])) {
            $msg .= "👨‍🏫 *Rekap Kehadiran Guru & Karyawan:*\n";
            $msg .= "• Total Guru/Staf : {$rekapGuru['total']}\n";
            $msg .= "• Hadir           : {$rekapGuru['hadir']} (Tepat: {$rekapGuru['tepat_waktu']}, Telat: {$rekapGuru['terlambat']})\n";
            
            $tidakHadirGuru = [];
            if (!empty($rekapGuru['izin'])) $tidakHadirGuru[] = "Izin: {$rekapGuru['izin']}";
            if (!empty($rekapGuru['sakit'])) $tidakHadirGuru[] = "Sakit: {$rekapGuru['sakit']}";
            if (!empty($rekapGuru['alpha'])) $tidakHadirGuru[] = "Alpha: {$rekapGuru['alpha']}";
            if (!empty($rekapGuru['belum_absen'])) $tidakHadirGuru[] = "Belum Absen: {$rekapGuru['belum_absen']}";
            
            if (!empty($tidakHadirGuru)) {
                $msg .= "• Belum/Tidak Hadir: " . implode(' | ', $tidakHadirGuru) . "\n";
            }
            
            if (!empty($rekapGuru['list_terlambat'])) {
                $msg .= "\n⚠️ *Guru/Staf Terlambat:*\n";
                foreach ($rekapGuru['list_terlambat'] as $lt) {
                    $jamStr = $lt['jam_masuk'] ?? '-';
                    $menitStr = !empty($lt['menit']) ? "+{$lt['menit']}m" : "Telat";
                    $shiftStr = !empty($lt['shift']) && $lt['shift'] !== '-' ? " ({$lt['shift']})" : '';
                    $msg .= "  • {$lt['nama']}: {$jamStr} [{$menitStr}]{$shiftStr}\n";
                }
            }

            $listTidakHadirDetail = [];
            if (!empty($rekapGuru['list_izin'])) {
                $listTidakHadirDetail[] = "  • Izin: " . implode(', ', $rekapGuru['list_izin']);
            }
            if (!empty($rekapGuru['list_sakit'])) {
                $listTidakHadirDetail[] = "  • Sakit: " . implode(', ', $rekapGuru['list_sakit']);
            }
            if (!empty($rekapGuru['list_alpha'])) {
                $listTidakHadirDetail[] = "  • Alpha: " . implode(', ', $rekapGuru['list_alpha']);
            }
            if (!empty($rekapGuru['list_belum_absen']) && count($rekapGuru['list_belum_absen']) <= 10) {
                $listTidakHadirDetail[] = "  • Belum Absen: " . implode(', ', $rekapGuru['list_belum_absen']);
            } elseif (!empty($rekapGuru['list_belum_absen'])) {
                $listTidakHadirDetail[] = "  • Belum Absen: " . count($rekapGuru['list_belum_absen']) . " orang";
            }

            if (!empty($listTidakHadirDetail)) {
                $msg .= "\n📋 *Keterangan Guru/Staf:*\n" . implode("\n", $listTidakHadirDetail) . "\n";
            }

            $msg .= str_repeat("─", 30) . "\n\n";
        }

        $statusLabels = [
            'T' => '⚠️ Terlambat',
            'A' => '❌ Alpha',
            'B' => '🏃 Bolos (Tidak Absen Pulang)',
            'I' => '📝 Izin',
            'S' => '🤒 Sakit'
        ];

        $hasDetails = false;
        foreach (['T', 'A', 'B', 'I', 'S'] as $status) {
            if (!isset($absentStudentsGrouped[$status])) {
                continue;
            }

            $students = $absentStudentsGrouped[$status];
            $count = is_countable($students) ? count($students) : iterator_count($students);
            if ($count > 0) {
                $hasDetails = true;
                $msg .= "*{$statusLabels[$status]}*: {$count} siswa\n";
            }
        }

        if (!$hasDetails) {
            $msg .= "🎉 *Nihil (Semua Hadir)*\n";
        }

        if (!empty($statsByJurusan)) {
            $msg .= "\n------\n";
            foreach ($statsByJurusan as $jurusan => $kelasData) {
                $msg .= "*Jurusan {$jurusan}*\n";
                foreach ($kelasData as $kelas => $stats) {
                    $msg .= "{$kelas}\n";
                    $msg .= "Total Siswa : {$stats['total']}\n";
                    $msg .= "Hadir : {$stats['H']}\n";
                    $msg .= "Terlambat: {$stats['T']}\n";
                    $msg .= "Alpa : {$stats['A']}\n";
                    $msg .= "Sakit : {$stats['S']}\n";
                    $msg .= "Izin : {$stats['I']}\n";
                    $msg .= "Bolos : {$stats['B']}\n\n";
                }
            }
        }

        $msg .= "Generated by System\n\n";

        return $msg;
    }

    /**
     * Dedicated Teacher & Staff Attendance Report with full name details
     */
    public static function teacherAttendanceReport(
        array $rekapGuru,
        ?string $tanggal = null,
        ?string $schoolName = null,
        bool $isFinal = false
    ): string {
        $tgl = $tanggal ?: now()->format('d/m/Y');
        $title = $isFinal ? "📋 *LAPORAN FINAL ABSENSI GURU & KARYAWAN*" : "👨‍🏫 *LAPORAN ABSENSI GURU & KARYAWAN*";

        $msg = "{$title}\n";
        if (!empty($schoolName)) {
            $msg .= "🏫 *" . trim($schoolName) . "*\n";
        }
        $msg .= "📅 Tanggal: {$tgl}\n";
        $msg .= str_repeat("─", 32) . "\n";
        $msg .= "📊 *RINGKASAN KEHADIRAN:*\n";
        $msg .= "• Total Guru & Staf  : *{$rekapGuru['total']} Orang*\n";
        $msg .= "• ✅ Hadir Tepat Waktu : *{$rekapGuru['tepat_waktu']} Orang*\n";
        $msg .= "• ⚠️ Terlambat        : *{$rekapGuru['terlambat']} Orang*\n";
        $msg .= "• 📝 Izin             : *{$rekapGuru['izin']} Orang*\n";
        $msg .= "• 🤒 Sakit            : *{$rekapGuru['sakit']} Orang*\n";
        $msg .= "• ❌ Alpha            : *{$rekapGuru['alpha']} Orang*\n";
        $msg .= "• ⏳ Belum Absen      : *{$rekapGuru['belum_absen']} Orang*\n";
        $msg .= str_repeat("─", 32) . "\n\n";

        // 1. Detail Terlambat
        if (!empty($rekapGuru['list_terlambat'])) {
            $count = count($rekapGuru['list_terlambat']);
            $msg .= "⚠️ *Terlambat ({$count}):*\n";
            $no = 1;
            foreach ($rekapGuru['list_terlambat'] as $item) {
                $shiftStr = ($item['shift'] && $item['shift'] !== '-') ? " - {$item['shift']}" : '';
                $menitStr = !empty($item['menit']) ? "+{$item['menit']} menit" : "Terlambat";
                $pulangStr = !empty($item['jam_pulang']) ? " s/d {$item['jam_pulang']}" : '';
                $msg .= "{$no}. *{$item['nama']}* (Masuk: {$item['jam_masuk']}{$pulangStr} | {$menitStr}{$shiftStr})\n";
                $no++;
            }
            $msg .= "\n";
        }

        // 3. Detail Izin
        if (!empty($rekapGuru['list_izin'])) {
            $count = count($rekapGuru['list_izin']);
            $msg .= "📝 *Izin ({$count}):*\n";
            $no = 1;
            foreach ($rekapGuru['list_izin'] as $item) {
                $ket = !empty($item['keterangan']) && $item['keterangan'] !== 'Izin' ? " ({$item['keterangan']})" : '';
                $msg .= "{$no}. *{$item['nama']}*{$ket}\n";
                $no++;
            }
            $msg .= "\n";
        }

        // 4. Detail Sakit
        if (!empty($rekapGuru['list_sakit'])) {
            $count = count($rekapGuru['list_sakit']);
            $msg .= "🤒 *Sakit ({$count}):*\n";
            $no = 1;
            foreach ($rekapGuru['list_sakit'] as $item) {
                $ket = !empty($item['keterangan']) && $item['keterangan'] !== 'Sakit' ? " ({$item['keterangan']})" : '';
                $msg .= "{$no}. *{$item['nama']}*{$ket}\n";
                $no++;
            }
            $msg .= "\n";
        }

        // 5. Detail Alpha
        if (!empty($rekapGuru['list_alpha'])) {
            $count = count($rekapGuru['list_alpha']);
            $msg .= "❌ *Alpha ({$count}):*\n";
            $no = 1;
            foreach ($rekapGuru['list_alpha'] as $item) {
                $msg .= "{$no}. *{$item['nama']}*\n";
                $no++;
            }
            $msg .= "\n";
        }

        // 6. Detail Belum Absen
        if (!empty($rekapGuru['list_belum_absen'])) {
            $count = count($rekapGuru['list_belum_absen']);
            $msg .= "⏳ *Belum Absen Masuk ({$count}):*\n";
            $no = 1;
            foreach ($rekapGuru['list_belum_absen'] as $item) {
                $shiftStr = ($item['shift'] && $item['shift'] !== '-') ? " ({$item['shift']})" : '';
                $msg .= "{$no}. *{$item['nama']}*{$shiftStr}\n";
                $no++;
            }
            $msg .= "\n";
        }

        $msg .= str_repeat("─", 32) . "\n";
        $msg .= "_Laporan otomatis sistem absensi_\n\n";

        return $msg;
    }

    /**
     * Abnormal attendance alert (frequent absences)
     */
    public static function abnormalAttendanceAlert(
        string $nama,
        string $kelas,
        int $alphaCount,
        int $bolosCount,
        int $totalDays,
        string $periodStart,
        string $periodEnd
    ): string {
        $msg = "⚠️ *PERINGATAN KETIDAKHADIRAN BERLEBIHAN*\n\n";
        $msg .= "Siswa: *{$nama}*\n";
        $msg .= "Kelas: {$kelas}\n";
        $msg .= "Periode: {$periodStart} - {$periodEnd}\n";
        $msg .= str_repeat("─", 30) . "\n";
        $msg .= "❌ Alpha: {$alphaCount} hari\n";
        $msg .= "🏃 Bolos: {$bolosCount} hari\n";
        $msg .= "📊 Total Ketidakhadiran: " . ($alphaCount + $bolosCount) . " dari {$totalDays} hari\n\n";
        $msg .= "Mohon segera ditindaklanjuti oleh wali kelas dan orang tua.\n\n";
        $msg .= "_Notifikasi otomatis dari sistem monitoring kehadiran._";

        return $msg;
    }

    /**
     * Teacher schedule notification
     */
    public static function teacherSchedule(string $namaGuru, array $jadwalHariIni): string
    {
        $msg = "📚 *Jadwal Mengajar Hari Ini*\n\n";
        $msg .= "Halo, *{$namaGuru}*,\n\n";
        $msg .= "📅 " . now()->locale('id')->isoFormat('dddd, D MMMM YYYY') . "\n";
        $msg .= str_repeat("─", 30) . "\n\n";

        if (empty($jadwalHariIni)) {
            $msg .= "Tidak ada jadwal mengajar hari ini.\n\n";
        } else {
            foreach ($jadwalHariIni as $jadwal) {
                $msg .= "🕐 {$jadwal['jam_mulai']} - {$jadwal['jam_selesai']}\n";
                $msg .= "📖 {$jadwal['mata_pelajaran']}\n";
                $msg .= "🏫 Kelas: {$jadwal['kelas']}\n\n";
            }
        }

        $msg .= "_Semangat mengajar!_\n";
        $msg .= "_Notifikasi otomatis dari sistem._";

        return $msg;
    }

    /**
     * Broadcast message template
     */
    public static function broadcast(string $title, string $message, ?string $footer = null): string
    {
        $msg = "📢 *{$title}*\n\n";
        $msg .= $message . "\n\n";

        if ($footer) {
            $msg .= "_{$footer}_";
        } else {
            $msg .= "_Pengumuman dari sistem sekolah._";
        }

        return $msg;
    }

    /**
     * Kegiatan check-in notification (siswa atau ortu)
     */
    public static function kegiatanCheckIn(
        string $nama,
        string $namaKegiatan,
        string $jam,
        string $tanggal,
        bool $isOrtu = false
    ): string {
        $closing = self::randomClosing($nama, $isOrtu);
        if ($isOrtu) {
            return "📋 *Notifikasi Kehadiran Kegiatan*\n\n" .
                "Halo, Orang Tua/Wali dari *{$nama}*,\n\n" .
                "Anak Anda telah hadir dalam kegiatan sekolah.\n\n" .
                "🎯 Kegiatan : *{$namaKegiatan}*\n" .
                "👤 Siswa   : {$nama}\n" .
                "📅 Tanggal  : {$tanggal}\n" .
                "🕐 Jam Masuk: {$jam}\n\n" .
                "{$closing}";
        }

        return "📋 *Notifikasi Kehadiran Kegiatan*\n\n" .
            "Halo, *{$nama}*,\n\n" .
            "Kehadiran Anda dalam kegiatan telah tercatat.\n\n" .
            "🎯 Kegiatan : *{$namaKegiatan}*\n" .
            "📅 Tanggal  : {$tanggal}\n" .
            "🕐 Jam Masuk: {$jam}\n\n" .
            "{$closing}";
    }

    /**
     * Laporan presensi per kegiatan untuk Wali Kelas
     */
    public static function kegiatanReportWaliKelas(
        string $namaKegiatan,
        string $namaKelas,
        string $namaWali,
        int $hadir,
        int $izin,
        int $sakit,
        int $alpha,
        array $listAbsen = []
    ): string {
        $msg = "🎯 *Laporan Presensi Kegiatan: {$namaKegiatan}*\n";
        $msg .= "🏫 Kelas: {$namaKelas}\n";
        $msg .= "👤 Wali Kelas: {$namaWali}\n";
        $msg .= "📅 Tanggal: " . now()->format('d/m/Y') . "\n";
        $msg .= "---------------------------\n";
        $msg .= "✅ Hadir: {$hadir}\n";
        if ($izin > 0) $msg .= "📝 Izin: {$izin}\n";
        if ($sakit > 0) $msg .= "🤒 Sakit: {$sakit}\n";
        if ($alpha > 0) $msg .= "❌ Belum/Tidak Absen: {$alpha}\n";
        $msg .= "---------------------------\n";

        if (!empty($listAbsen)) {
            $msg .= "*Detail Siswa Tidak Hadir:*\n";
            foreach ($listAbsen as $item) {
                $msg .= "- {$item}\n";
            }
            $msg .= "\n";
        } else {
            $msg .= "🎉 *Semua Siswa Terdaftar Hadir*\n\n";
        }

        $msg .= "_Generated by System_";
        return $msg;
    }

    /**
     * Laporan presensi per kegiatan Global (Seluruh Kelas)
     */
    public static function kegiatanReportGlobal(
        string $namaKegiatan,
        int $totalHadir,
        int $totalIzin,
        int $totalSakit,
        int $totalAlpha,
        array $statsByKelas = []
    ): string {
        $msg = "🎯 *Laporan Presensi Kegiatan*\n";
        $msg .= "📋 Kegiatan: *{$namaKegiatan}*\n";
        $msg .= "📅 Tanggal: " . now()->format('d/m/Y') . "\n";
        $msg .= str_repeat("─", 30) . "\n";
        $msg .= "✅ Total Hadir: {$totalHadir}\n";
        if ($totalIzin > 0) $msg .= "📝 Total Izin: {$totalIzin}\n";
        if ($totalSakit > 0) $msg .= "🤒 Total Sakit: {$totalSakit}\n";
        if ($totalAlpha > 0) $msg .= "❌ Belum/Tidak Absen: {$totalAlpha}\n";
        $msg .= str_repeat("─", 30) . "\n\n";

        if (!empty($statsByKelas)) {
            $msg .= "*Rincian Per Kelas:*\n";
            foreach ($statsByKelas as $kelas => $st) {
                $msg .= "• *{$kelas}*: {$st['H']} Hadir";
                if (!empty($st['I'])) $msg .= ", {$st['I']} Izin";
                if (!empty($st['S'])) $msg .= ", {$st['S']} Sakit";
                if (!empty($st['A'])) $msg .= ", {$st['A']} Belum Absen";
                $msg .= "\n";
            }
            $msg .= "\n";
        }

        $msg .= "Generated by System\n\n";
        return $msg;
    }

    /**
     * Notifikasi Pengajuan Izin/Sakit Baru ke Wali Kelas
     */
    public static function leaveSubmittedToTeacher(
        string $namaWali,
        string $namaSiswa,
        string $kelas,
        string $jenis,
        string $tglMulai,
        string $tglSelesai,
        string $keterangan,
        string $code,
        ?string $buktiUrl = null
    ): string {
        $msg = "📩 *PENGAJUAN " . strtoupper($jenis) . " SISWA*\n\n";
        $msg .= "Yth. Bapak/Ibu Wali Kelas *{$namaWali}*,\n\n";
        $msg .= "Terdapat permohonan *" . ucfirst($jenis) . "* baru dari siswa Anda:\n";
        $msg .= "👤 Nama Siswa : *{$namaSiswa}*\n";
        $msg .= "🏫 Kelas      : {$kelas}\n";
        $msg .= "📋 Jenis      : *" . ucfirst($jenis) . "*\n";
        $msg .= "📅 Rentang    : {$tglMulai}" . ($tglMulai !== $tglSelesai ? " s/d {$tglSelesai}" : "") . "\n";
        $msg .= "📝 Alasan     : {$keterangan}\n";
        if (!empty($buktiUrl)) {
            $msg .= "📎 Bukti      : {$buktiUrl}\n";
        }
        $msg .= "🔖 Kode Izin  : `{$code}`\n\n";
        $msg .= "⚡ *Aksi Cepat via WhatsApp:*\n";
        $msg .= "• Balas: `acc {$code}` untuk *menyetujui*\n";
        $msg .= "• Balas: `tolak {$code} [alasan]` untuk *menolak*\n\n";
        $msg .= "_Atau login ke Web Admin / Dashboard Sekolah._";
        return $msg;
    }

    /**
     * Notifikasi Pengajuan Izin/Sakit Disetujui ke Orang Tua / Siswa
     */
    public static function leaveApprovedToParent(
        string $namaSiswa,
        string $jenis,
        string $tglMulai,
        string $tglSelesai,
        string $approverName
    ): string {
        $msg = "✅ *PENGAJUAN " . strtoupper($jenis) . " DISETUJUI*\n\n";
        $msg .= "Yth. Orang Tua / Wali dari *{$namaSiswa}*,\n\n";
        $msg .= "Permohonan *" . ucfirst($jenis) . "* telah *DISETUJUI* oleh pihak sekolah.\n\n";
        $msg .= "👤 Nama Siswa : *{$namaSiswa}*\n";
        $msg .= "📋 Keterangan : *" . ucfirst($jenis) . "*\n";
        $msg .= "📅 Tanggal    : {$tglMulai}" . ($tglMulai !== $tglSelesai ? " s/d {$tglSelesai}" : "") . "\n";
        $msg .= "✍️ Disetujui  : {$approverName}\n\n";
        $msg .= "Status absensi siswa telah otomatis diperbarui pada sistem sekolah.\n\n";
        $msg .= "_Terima kasih atas kerja sama Anda._ 🙏";
        return $msg;
    }

    /**
     * Notifikasi Pengajuan Izin/Sakit Ditolak ke Orang Tua / Siswa
     */
    public static function leaveRejectedToParent(
        string $namaSiswa,
        string $jenis,
        string $tglMulai,
        string $tglSelesai,
        string $reason
    ): string {
        $msg = "⚠️ *PEMBERITAHUAN PENGAJUAN " . strtoupper($jenis) . "*\n\n";
        $msg .= "Yth. Orang Tua / Wali dari *{$namaSiswa}*,\n\n";
        $msg .= "Mohon maaf, permohonan *" . ucfirst($jenis) . "* untuk tanggal {$tglMulai}" . ($tglMulai !== $tglSelesai ? " s/d {$tglSelesai}" : "") . " *BELUM DAPAT DISETUJUI*.\n\n";
        $msg .= "📌 *Alasan:* {$reason}\n\n";
        $msg .= "Silakan hubungi pihak sekolah atau Wali Kelas untuk informasi lebih lanjut.\n\n";
        $msg .= "_Terima kasih._ 🙏";
        return $msg;
    }

    /**
     * Notifikasi Transaksi Tabungan Siswa (Setor / Tarik) ke Orang Tua & Siswa
     */
    public static function tabunganTransaction(
        string $namaSiswa,
        string $nis,
        string $kelas,
        string $jenis,
        int $nominal,
        int $saldoAkhir,
        string $tanggal,
        string $waktu,
        string $code,
        string $petugas,
        ?string $keterangan = null,
        bool $isParent = true,
        ?int $schoolId = null
    ): string {
        $jenisLabel = $jenis === 'tarik' ? 'TARIK TUNAI' : 'SETOR TUNAI';
        $emoji = $jenis === 'tarik' ? '📤' : '💰';
        $nominalStr = 'Rp ' . number_format($nominal, 0, ',', '.');
        $saldoStr = 'Rp ' . number_format($saldoAkhir, 0, ',', '.');
        $ketStr = !empty($keterangan) ? $keterangan : '-';

        $category = $isParent ? 'tabungan_ortu' : 'tabungan_siswa';
        $custom = self::resolveCustomTemplate($schoolId, $category, [
            '{nama}'       => $namaSiswa,
            '{nis}'        => $nis,
            '{kelas}'      => $kelas,
            '{jenis}'      => $jenisLabel,
            '{nominal}'    => $nominalStr,
            '{saldo}'      => $saldoStr,
            '{tanggal}'    => $tanggal,
            '{jam}'        => $waktu,
            '{waktu}'      => $waktu,
            '{kode}'       => $code,
            '{petugas}'      => $petugas,
            '{keterangan}'   => $ketStr,
            '{nama_sekolah}' => self::getSchoolName($schoolId),
        ], $code);

        if ($custom !== null) {
            return $custom;
        }

        $greeting = self::randomGreeting($namaSiswa, $isParent, $schoolId);
        $closing = self::randomClosing($namaSiswa, $isParent, $schoolId);

        $msg = "{$emoji} *INFORMASI TABUNGAN SISWA ({$jenisLabel})*\n\n";
        $msg .= "{$greeting}\n\n";
        if ($isParent) {
            $msg .= "Kami informasikan transaksi tabungan putra/putri Anda telah tercatat di sistem sekolah:\n\n";
        } else {
            $msg .= "Transaksi buku tabungan Anda telah berhasil tercatat:\n\n";
        }
        $msg .= "👤 Nama Siswa   : *{$namaSiswa}*\n";
        $msg .= "🆔 NIS / Kelas  : {$nis} / {$kelas}\n";
        $msg .= "📋 Jenis Mutasi : *{$jenisLabel}*\n";
        $msg .= "💵 Nominal      : *{$nominalStr}*\n";
        $msg .= "🏦 Saldo Akhir  : *{$saldoStr}*\n";
        $msg .= "📅 Waktu        : {$tanggal} ({$waktu} WIB)\n";
        if (!empty($keterangan)) {
            $msg .= "📝 Keterangan   : {$keterangan}\n";
        }
        $msg .= "👨‍💼 Petugas      : {$petugas}\n";
        $msg .= "🔖 No. Ref      : `{$code}`";
        $msg .= $closing;

        return $msg;
    }

    /**
     * Pengingat waktu sholat (5 waktu + Dhuha) ke Grup WhatsApp Kelas
     */
    public static function prayerReminderClass(
        string $prayerKey,
        string $prayerTime,
        string $namaKelas,
        string $tanggalLabel,
        string $tzLabel = 'WIB',
        int $minutesBefore = 0,
        bool $isFriday = false,
        ?int $schoolId = null
    ): string {
        $prayerKey = strtolower($prayerKey);

        $prayerName = match ($prayerKey) {
            'subuh'   => 'Sholat Subuh',
            'dhuha'   => 'Sholat Dhuha',
            'dzuhur'  => $isFriday ? 'Sholat Jumat' : 'Sholat Dzuhur',
            'ashar'   => 'Sholat Ashar',
            'maghrib' => 'Sholat Maghrib',
            'isya'    => 'Sholat Isya',
            default   => 'Sholat ' . ucfirst($prayerKey),
        };

        $emoji = match ($prayerKey) {
            'subuh'   => '🌅',
            'dhuha'   => '☀️',
            'dzuhur'  => '🕌',
            'ashar'   => '🌤️',
            'maghrib' => '🌆',
            'isya'    => '🌙',
            default   => '🕌',
        };

        $leadText = $minutesBefore > 0
            ? "Sebentar lagi (±{$minutesBefore} menit lagi) akan memasuki waktu *{$prayerName}*."
            : "Telah memasuki waktu *{$prayerName}*.";

        $schoolName = ($schoolId && $schoolId > 0)
            ? (\App\Models\School::find($schoolId)?->name ?? 'Sekolah')
            : 'Sekolah';

        $variables = [
            '{sholat}'           => $prayerName,
            '{sholat_upper}'     => strtoupper($prayerName),
            '{waktu}'            => "{$prayerTime} {$tzLabel}",
            '{waktu_sholat}'     => "{$prayerTime} {$tzLabel}",
            '{jam}'              => $prayerTime,
            '{zona_waktu}'       => $tzLabel,
            '{kelas}'            => $namaKelas,
            '{tanggal}'          => $tanggalLabel,
            '{menit}'            => (string) $minutesBefore,
            '{keterangan_waktu}' => $leadText,
            '{nama_sekolah}'     => $schoolName,
        ];

        // 1. Cek custom template langsung dari Pengaturan Sekolah
        $settingTemplate = \App\Models\Setting::getVal('prayer_reminder_template', '', $schoolId);
        if (!empty($settingTemplate)) {
            return strtr($settingTemplate, $variables);
        }

        // 2. Cek variasi custom template dari menu Template Pesan Notifikasi
        $custom = self::resolveCustomTemplate($schoolId, 'prayer_reminder', $variables, $prayerKey . '_' . $namaKelas);
        if ($custom !== null) {
            return $custom;
        }

        $advice = match ($prayerKey) {
            'dhuha' => 'Mari sejenak menunaikan Sholat Dhuha agar belajar dan aktivitas hari ini penuh keberkahan. 🤲',
            'dzuhur' => $isFriday
                ? 'Bagi siswa laki-laki harap bersiap menunaikan Sholat Jumat, dan bagi siswi menunaikan Sholat Dzuhur. 🤲'
                : 'Mari hentikan aktivitas sejenak untuk menunaikan sholat berjamaah tepat waktu. 🤲',
            default => 'Mari sejenak berwudhu dan menunaikan sholat tepat waktu. Semoga Allah memberkahi langkah kita. 🤲',
        };

        $msg  = "{$emoji} *PENGINGAT WAKTU " . strtoupper($prayerName) . "*\n\n";
        $msg .= "Assalamu'alaikum Wr. Wb.\n";
        $msg .= "Yth. Siswa/i & Wali Kelas *{$namaKelas}*,\n\n";
        $msg .= "{$leadText}\n\n";
        $msg .= "📅 Hari/Tanggal : {$tanggalLabel}\n";
        $msg .= "🕐 Waktu Masuk  : *{$prayerTime} {$tzLabel}*\n";
        $msg .= "🏫 Kelas        : {$namaKelas}\n\n";
        $msg .= "{$advice}\n\n";
        $msg .= "_Jadwal dihitung otomatis sesuai koordinat sekolah (Standar Kemenag RI)._";

        return $msg;
    }
}
