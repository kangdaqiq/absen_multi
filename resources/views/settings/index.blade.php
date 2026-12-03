@extends('layouts.app')

@section('title', 'Pengaturan Sekolah')

@section('content')
    <x-page-header 
        title="Pengaturan Sekolah" 
        subtitle="Konfigurasi identitas sekolah, WhatsApp gateway, dan preferensi sistem" 
        icon="fas fa-cog" 
    />

    <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div x-data="{ activeTab: 'general' }"
            class="rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-dark">
            <!-- Tabs Header -->
            <div class="border-b border-gray-200 px-5 dark:border-gray-800">
                <nav class="flex gap-4">
                    <button @click.prevent="activeTab = 'general'"
                        :class="activeTab === 'general' ? 'border-brand-500 text-brand-500' : 'border-transparent text-gray-500 hover:text-gray-800 dark:hover:text-white'"
                        class="border-b-2 py-4 px-2 text-sm font-medium transition-colors">
                        Umum
                    </button>
                    <button @click.prevent="activeTab = 'automation'"
                        :class="activeTab === 'automation' ? 'border-brand-500 text-brand-500' : 'border-transparent text-gray-500 hover:text-gray-800 dark:hover:text-white'"
                        class="border-b-2 py-4 px-2 text-sm font-medium transition-colors">
                        Otomatisasi & Notifikasi
                    </button>
                    <button @click.prevent="activeTab = 'geofence'; setTimeout(() => { if (window.initGeofenceMap) window.initGeofenceMap(); }, 150);"
                        :class="activeTab === 'geofence' ? 'border-brand-500 text-brand-500' : 'border-transparent text-gray-500 hover:text-gray-800 dark:hover:text-white'"
                        class="border-b-2 py-4 px-2 text-sm font-medium transition-colors flex items-center gap-1.5">
                        <i class="fas fa-map-marker-alt text-xs"></i> Lokasi & Geofence (Mobile)
                    </button>
                    <button @click.prevent="activeTab = 'prayer'"
                        :class="activeTab === 'prayer' ? 'border-brand-500 text-brand-500' : 'border-transparent text-gray-500 hover:text-gray-800 dark:hover:text-white'"
                        class="border-b-2 py-4 px-2 text-sm font-medium transition-colors flex items-center gap-1.5">
                        <i class="fas fa-mosque text-xs"></i> Waktu & Absensi Sholat
                    </button>
                    @if(config('app.mode') === 'self_hosted' && (auth()->user()->isSuperAdmin() || auth()->user()->isAdmin()))
                    <button @click.prevent="activeTab = 'license'"
                        :class="activeTab === 'license' ? 'border-brand-500 text-brand-500' : 'border-transparent text-gray-500 hover:text-gray-800 dark:hover:text-white'"
                        class="border-b-2 py-4 px-2 text-sm font-medium transition-colors">
                        Lisensi Aplikasi
                    </button>
                    @endif
                </nav>
            </div>

            <!-- Tab Content -->
            <div class="p-6">
                <!-- Tab Umum -->
                <div x-show="activeTab === 'general'" x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="space-y-6">

                    <h3
                        class="text-lg font-semibold text-gray-800 dark:text-white/90 border-b border-gray-200 dark:border-gray-800 pb-2">
                        Konfigurasi Umum</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-6">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Nama
                                    Sekolah</label>
                                <input type="text" name="nama_sekolah"
                                    value="{{ $settings['nama_sekolah'] ?? 'SMK Assuniyah Tumijajar' }}"
                                    class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Alamat
                                    Sekolah (Kop Surat)</label>
                                <textarea name="alamat_sekolah" rows="3"
                                    class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">{{ $settings['alamat_sekolah'] ?? '' }}</textarea>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Kota / Lokasi
                                    Tanda Tangan (Laporan)</label>
                                <input type="text" name="alamat_ttd" value="{{ $settings['alamat_ttd'] ?? 'Jakarta' }}"
                                    placeholder="Contoh: Jakarta"
                                    class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Zona Waktu (Timezone)</label>
                                @php
                                    $currentTimezone = $settings['timezone'] ?? config('app.timezone', 'Asia/Jakarta');
                                @endphp
                                <select name="timezone"
                                    class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                    <option value="Asia/Jakarta" {{ $currentTimezone === 'Asia/Jakarta' ? 'selected' : '' }}>WIB - Waktu Indonesia Barat (UTC+07:00)</option>
                                    <option value="Asia/Makassar" {{ $currentTimezone === 'Asia/Makassar' ? 'selected' : '' }}>WITA - Waktu Indonesia Tengah (UTC+08:00)</option>
                                    <option value="Asia/Jayapura" {{ $currentTimezone === 'Asia/Jayapura' ? 'selected' : '' }}>WIT - Waktu Indonesia Timur (UTC+09:00)</option>
                                </select>
                                <p class="mt-1 text-xs text-gray-500">Zona waktu digunakan untuk sinkronisasi jam absensi, laporan, dan jadwal otomatis.</p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Kepala Sekolah</label>
                                    <input type="text" name="nama_kepala_sekolah" value="{{ $settings['nama_kepala_sekolah'] ?? '' }}"
                                        placeholder="Contoh: Drs. Ahmad Fauzi, M.Pd"
                                        class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">NIP Kepala Sekolah</label>
                                    <input type="text" name="nip_kepala_sekolah" value="{{ $settings['nip_kepala_sekolah'] ?? '' }}"
                                        placeholder="Masukkan NIP"
                                        class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Waka Kesiswaan</label>
                                    <input type="text" name="nama_waka_kesiswaan" value="{{ $settings['nama_waka_kesiswaan'] ?? '' }}"
                                        placeholder="Contoh: Siti Nurhaliza, S.Pd"
                                        class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">NIP Waka Kesiswaan</label>
                                    <input type="text" name="nip_waka_kesiswaan" value="{{ $settings['nip_waka_kesiswaan'] ?? '' }}"
                                        placeholder="Masukkan NIP"
                                        class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                </div>
                            </div>
                        </div>{{-- end kolom kiri --}}

                        <div class="space-y-6">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Logo
                                    Sekolah</label>
                                <div class="mb-3">
                                    @php
                                        $logo = $settings['logo_filename'] ?? '';
                                        $logoUrl = asset('images/logo/logo-icon.svg'); // Default Jagat Absen

                                        if (!empty($logo) && $logo !== 'logo.png') {
                                            if (\Illuminate\Support\Str::startsWith($logo, ['http://', 'https://'])) {
                                                $logoUrl = $logo;
                                            } elseif (file_exists(storage_path('app/public/' . $logo)) || file_exists(public_path('storage/' . $logo))) {
                                                $logoUrl = asset('storage/' . ltrim($logo, '/'));
                                            } elseif (file_exists(public_path('images/logo/' . $logo))) {
                                                $logoUrl = asset('images/logo/' . $logo);
                                            } else {
                                                $logoUrl = asset('storage/' . ltrim($logo, '/'));
                                            }
                                        }
                                    @endphp
                                    <div
                                        class="rounded-lg border border-gray-200 p-2 dark:border-gray-800 inline-block bg-white dark:bg-gray-800">
                                        <img src="{{ $logoUrl }}" alt="Logo" id="logo-preview" class="h-24 object-contain">
                                    </div>
                                </div>
                                <input type="file" name="logo" id="logo-input" accept="image/*"
                                    class="w-full cursor-pointer rounded-lg border border-gray-200 bg-transparent text-sm outline-none dark:border-gray-800 dark:bg-gray-900 dark:text-white file:mr-4 file:py-2 file:px-4 file:rounded-l-lg file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-gray-800 dark:file:text-white dark:hover:file:bg-gray-700">
                                <p class="mt-1 text-xs text-gray-500">Format: JPG, PNG, GIF, SVG. Maksimal 10MB</p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Kop Surat
                                    Sekolah (Header Laporan)</label>
                                <div class="mb-3">
                                    @php
                                        $kopSurat = !empty($settings['kop_surat']) ? $settings['kop_surat'] : 'default_kop.png';
                                        $isStorageKop = \Illuminate\Support\Str::startsWith($kopSurat, 'schools/');
                                        $kopUrl = asset('img/default_kop.png'); // Default

                                        if ($isStorageKop && file_exists(storage_path('app/public/' . $kopSurat))) {
                                            $kopUrl = asset('storage/' . $kopSurat);
                                        } elseif (!$isStorageKop && file_exists(public_path('img/' . $kopSurat))) {
                                            $kopUrl = asset('img/' . $kopSurat);
                                        }
                                    @endphp
                                    <div
                                        class="rounded-lg border border-gray-200 p-2 dark:border-gray-800 bg-white dark:bg-gray-800 w-full overflow-hidden flex justify-center">
                                        <img src="{{ $kopUrl }}" alt="Kop Surat" id="kop-preview" class="h-24 object-contain max-w-full">
                                    </div>
                                </div>
                                <input type="file" name="kop_surat" id="kop-input" accept="image/jpeg,image/png,image/jpg"
                                    class="w-full cursor-pointer rounded-lg border border-gray-200 bg-transparent text-sm outline-none dark:border-gray-800 dark:bg-gray-900 dark:text-white file:mr-4 file:py-2 file:px-4 file:rounded-l-lg file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-gray-800 dark:file:text-white dark:hover:file:bg-gray-700">
                                <p class="mt-1 text-xs text-gray-500">Format: JPG, PNG. Rekomendasi resolusi lebar (contoh: 1200x200px). Maksimal 5MB.</p>
                            </div>

                            <!-- Pengaturan Branding PWA (Custom Nama & Logo Aplikasi Mobile Web) -->
                            <div class="rounded-xl border border-indigo-200/80 dark:border-indigo-900/60 p-4 bg-indigo-50/40 dark:bg-indigo-950/20 space-y-4">
                                <div class="flex items-center justify-between border-b border-indigo-100 dark:border-indigo-900/50 pb-2.5">
                                    <div>
                                        <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90 flex items-center gap-2">
                                            <i class="fas fa-mobile-screen-button text-indigo-600"></i>
                                            <span>Branding Aplikasi PWA (Custom Sekolah)</span>
                                        </h4>
                                        <p class="text-xs text-gray-500 mt-0.5">Kustomisasi Nama & Ikon aplikasi saat di-install ke layar utama HP Guru/Siswa.</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Nama Aplikasi PWA</label>
                                        <input type="text" name="pwa_app_name"
                                            value="{{ $settings['pwa_app_name'] ?? ($settings['nama_sekolah'] ?? '') }}"
                                            placeholder="Contoh: E-Presensi SMKN 1"
                                            class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Singkatan Ikon HP (Maks 15 Huruf)</label>
                                        <input type="text" name="pwa_short_name" maxlength="20"
                                            value="{{ $settings['pwa_short_name'] ?? '' }}"
                                            placeholder="Contoh: SMKN 1"
                                            class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Tagline / Deskripsi Halaman Login PWA</label>
                                    <input type="text" name="pwa_description"
                                        value="{{ $settings['pwa_description'] ?? '' }}"
                                        placeholder="Contoh: Sistem Presensi & Jurnal Mengajar Digital Terpadu"
                                        class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Ikon / Logo Khusus PWA (Opsional)</label>
                                    <input type="file" name="pwa_logo" accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                        class="w-full cursor-pointer rounded-lg border border-gray-200 bg-white text-xs outline-none dark:border-gray-800 dark:bg-gray-900 dark:text-white file:mr-3 file:py-1.5 file:px-3 file:rounded-l-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                    <p class="mt-1 text-[11px] text-gray-500">Jika dikosongkan, PWA otomatis memakai <strong>Logo Sekolah</strong> di atas (otomatis di-resize ke 192x192 & 512x512 PNG).</p>
                                </div>

                                @php
                                    $currentSchoolObj = auth()->user()?->school;
                                    $pwaSchoolParam = $currentSchoolObj?->code ?: (auth()->user()?->school_id ?: 'default');
                                    $fullPwaUrl = 'https://apps.jagattech.my.id/?school=' . $pwaSchoolParam;
                                @endphp
                                <div x-data="{ copied: false }" class="rounded-lg bg-white dark:bg-gray-900 border border-indigo-100 dark:border-gray-800 p-3 text-xs text-gray-600 dark:text-gray-300">
                                    <div class="font-semibold text-indigo-700 dark:text-indigo-400 mb-1.5">Link Aplikasi PWA Sekolah Anda:</div>
                                    <div class="flex items-center gap-2">
                                        <code class="flex-1 px-2.5 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 text-indigo-600 dark:text-indigo-300 font-mono break-all select-all">{{ $fullPwaUrl }}</code>
                                        <button type="button"
                                            @click="navigator.clipboard.writeText('{{ $fullPwaUrl }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                            class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold transition-colors cursor-pointer">
                                            <i class="fas" :class="copied ? 'fa-check' : 'fa-copy'"></i>
                                            <span x-text="copied ? 'Tersalin!' : 'Salin Link'"></span>
                                        </button>
                                        <a href="{{ $fullPwaUrl }}" target="_blank"
                                            class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-indigo-200 dark:border-gray-700 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-gray-800 font-semibold transition-colors"
                                            title="Buka PWA">
                                            <i class="fas fa-external-link-alt"></i>
                                        </a>
                                    </div>
                                    <p class="mt-1.5 text-[11px] text-gray-500">Bagikan link di atas kepada Guru & Siswa (atau cukup login sekali di <strong>https://apps.jagattech.my.id</strong>) agar logo & nama aplikasi di HP otomatis berubah menjadi identitas sekolah ini.</p>
                                </div>
                            </div>

                            <div
                                class="rounded-lg border border-gray-200 p-4 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50">
                                <h4 class="mb-4 text-sm font-semibold text-gray-800 dark:text-white/90">Pengaturan Absen
                                    Pulang</h4>

                                <div class="mb-4">
                                    <label class="flex items-center cursor-pointer select-none">
                                        <div class="relative">
                                            <input type="checkbox" id="enable_checkout_attendance"
                                                name="enable_checkout_attendance" value="true" class="sr-only" {{ ($settings['enable_checkout_attendance'] ?? 'true') === 'true' ? 'checked' : '' }}>
                                            <div
                                                class="block h-6 w-10 rounded-full bg-gray-300 dark:bg-gray-600 toggle-bg transition">
                                            </div>
                                            <div
                                                class="dot absolute left-1 top-1 h-4 w-4 rounded-full bg-white transition toggle-dot">
                                            </div>
                                        </div>
                                        <div class="ml-3 font-medium text-gray-800 dark:text-white/90 text-sm">Aktifkan
                                            Absen Pulang (Siswa)</div>
                                    </label>
                                    <p class="mt-1 ml-13 text-xs text-gray-500">Jika dinonaktifkan, siswa hanya perlu absen
                                        masuk (1x scan). Jika diaktifkan, siswa perlu absen masuk dan pulang (2x scan).</p>
                                </div>

                                <div>
                                    <label class="flex items-center cursor-pointer select-none">
                                        <div class="relative">
                                            <input type="checkbox" id="enable_checkout_teacher"
                                                name="enable_checkout_teacher" value="true" class="sr-only" {{ ($settings['enable_checkout_teacher'] ?? 'false') === 'true' ? 'checked' : '' }}>
                                            <div
                                                class="block h-6 w-10 rounded-full bg-gray-300 dark:bg-gray-600 toggle-bg transition">
                                            </div>
                                            <div
                                                class="dot absolute left-1 top-1 h-4 w-4 rounded-full bg-white transition toggle-dot">
                                            </div>
                                        </div>
                                        <div class="ml-3 font-medium text-gray-800 dark:text-white/90 text-sm">Aktifkan
                                            Absen Pulang (Karyawan/Guru)</div>
                                    </label>
                                    <p class="mt-1 ml-13 text-xs text-gray-500">Jika diaktifkan, Karyawan/Guru diwajibkan
                                        untuk menempelkan kartu kembali saat Jam Pulang.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab Otomatisasi -->
                <div x-show="activeTab === 'automation'" style="display: none;"
                    x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100" class="space-y-6">

                    <h3
                        class="text-lg font-semibold text-gray-800 dark:text-white/90 border-b border-gray-200 dark:border-gray-800 pb-2">
                        Konfigurasi Jadwal Otomatis (Scheduler)</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Proses Absensi
                                Harian (Auto Bolos/Alpha)</label>
                            <input type="time" name="schedule_process_daily"
                                value="{{ $settings['schedule_process_daily'] ?? '13:30' }}"
                                class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                            <p class="mt-1 text-xs text-gray-500">Waktu sistem memproses siswa yang tidak hadir (Alpha) atau
                                tidak absen pulang (Bolos)</p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Laporan Harian</label>
                            <input type="time" name="schedule_daily_report"
                                value="{{ $settings['schedule_daily_report'] ?? '08:15' }}"
                                class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                            <p class="mt-1 text-xs text-gray-500">Waktu pengiriman rekap kehadiran ke grup kelas & wali
                                kelas</p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Masa Berlaku Izin Sakit (Hari)</label>
                            <input type="number" name="sakit_max_days" min="1" max="30"
                                value="{{ $settings['sakit_max_days'] ?? '2' }}"
                                class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                            <p class="mt-1 text-xs text-gray-500">Jumlah hari izin "Sakit" berlaku (Contoh: 2 hari berarti jika hari ini izin sakit, besok otomatis masih izin sakit bila tidak absen masuk).</p>
                        </div>


                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Masa Kadaluarsa Last Seen WA (Hari)</label>
                            <input type="number" name="last_seen_expiry_days" min="1" max="365"
                                value="{{ $settings['last_seen_expiry_days'] ?? '3' }}"
                                class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                            <p class="mt-1 text-xs text-gray-500">Batas masa aktif status last_seen WhatsApp secara global (Default: 3 hari = 72 jam, Maks: 365 hari)</p>
                        </div>
                    </div>

                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 border-b border-gray-200 dark:border-gray-800 pb-2 mt-8">
                        📢 Pengaturan Pengiriman Notifikasi Kehadiran
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- WhatsApp Notifications -->
                        <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50 space-y-4">
                            <h4 class="font-semibold text-sm text-gray-800 dark:text-white/90 border-b border-gray-200 dark:border-gray-800 pb-2 flex items-center gap-1.5">
                                <i class="fab fa-whatsapp text-success-500"></i> Notifikasi WhatsApp
                            </h4>

                            <div>
                                <label class="flex items-center cursor-pointer select-none">
                                    <div class="relative">
                                        <input type="checkbox" id="notification_wa_siswa"
                                            name="notification_wa_siswa" value="true" class="sr-only" {{ ($settings['notification_wa_siswa'] ?? 'true') === 'true' ? 'checked' : '' }}>
                                        <div class="block h-6 w-10 rounded-full bg-gray-300 dark:bg-gray-600 toggle-bg transition"></div>
                                        <div class="dot absolute left-1 top-1 h-4 w-4 rounded-full bg-white transition toggle-dot"></div>
                                    </div>
                                    <div class="ml-3 font-medium text-gray-800 dark:text-white/90 text-sm">Notif WA Siswa</div>
                                </label>
                                <p class="mt-1 ml-13 text-xs text-gray-500">Aktifkan pengiriman notifikasi/alert WA ke nomor siswa.</p>
                            </div>

                            <div>
                                <label class="flex items-center cursor-pointer select-none">
                                    <div class="relative">
                                        <input type="checkbox" id="notification_wa_ortu"
                                            name="notification_wa_ortu" value="true" class="sr-only" {{ ($settings['notification_wa_ortu'] ?? 'true') === 'true' ? 'checked' : '' }}>
                                        <div class="block h-6 w-10 rounded-full bg-gray-300 dark:bg-gray-600 toggle-bg transition"></div>
                                        <div class="dot absolute left-1 top-1 h-4 w-4 rounded-full bg-white transition toggle-dot"></div>
                                    </div>
                                    <div class="ml-3 font-medium text-gray-800 dark:text-white/90 text-sm">Notif WA Ortu</div>
                                </label>
                                <p class="mt-1 ml-13 text-xs text-gray-500">Aktifkan pengiriman notifikasi/alert WA ke nomor orang tua / wali.</p>
                            </div>
                        </div>

                        <!-- Telegram Notifications -->
                        <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50 space-y-4">
                            <h4 class="font-semibold text-sm text-gray-800 dark:text-white/90 border-b border-gray-200 dark:border-gray-800 pb-2 flex items-center gap-1.5">
                                <i class="fab fa-telegram-plane text-brand-500"></i> Notifikasi Telegram
                            </h4>

                            <div>
                                <label class="flex items-center cursor-pointer select-none">
                                    <div class="relative">
                                        <input type="checkbox" id="notification_tele_siswa"
                                            name="notification_tele_siswa" value="true" class="sr-only" {{ ($settings['notification_tele_siswa'] ?? 'true') === 'true' ? 'checked' : '' }}>
                                        <div class="block h-6 w-10 rounded-full bg-gray-300 dark:bg-gray-600 toggle-bg transition"></div>
                                        <div class="dot absolute left-1 top-1 h-4 w-4 rounded-full bg-white transition toggle-dot"></div>
                                    </div>
                                    <div class="ml-3 font-medium text-gray-800 dark:text-white/90 text-sm">Notif Telegram Siswa</div>
                                </label>
                                <p class="mt-1 ml-13 text-xs text-gray-500">Aktifkan pengiriman notifikasi/alert Telegram ke akun siswa.</p>
                            </div>

                            <div>
                                <label class="flex items-center cursor-pointer select-none">
                                    <div class="relative">
                                        <input type="checkbox" id="notification_tele_ortu"
                                            name="notification_tele_ortu" value="true" class="sr-only" {{ ($settings['notification_tele_ortu'] ?? 'true') === 'true' ? 'checked' : '' }}>
                                        <div class="block h-6 w-10 rounded-full bg-gray-300 dark:bg-gray-600 toggle-bg transition"></div>
                                        <div class="dot absolute left-1 top-1 h-4 w-4 rounded-full bg-white transition toggle-dot"></div>
                                    </div>
                                    <div class="ml-3 font-medium text-gray-800 dark:text-white/90 text-sm">Notif Telegram Ortu</div>
                                </label>
                                <p class="mt-1 ml-13 text-xs text-gray-500">Aktifkan pengiriman notifikasi/alert Telegram ke akun orang tua / wali.</p>
                            </div>
                        </div>
                    </div>

                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 border-b border-gray-200 dark:border-gray-800 pb-2 mt-8">
                        🎂 Ucapan Selamat Ulang Tahun (Otomatis Pukul 00.01)
                    </h3>

                    <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50">
                        <div class="mb-5">
                            <label class="flex items-center cursor-pointer select-none">
                                <div class="relative">
                                    <input type="checkbox" id="enable_birthday_greeting"
                                        name="enable_birthday_greeting" value="true" class="sr-only" {{ ($settings['enable_birthday_greeting'] ?? 'false') === 'true' ? 'checked' : '' }}>
                                    <div class="block h-6 w-10 rounded-full bg-gray-300 dark:bg-gray-600 toggle-bg transition"></div>
                                    <div class="dot absolute left-1 top-1 h-4 w-4 rounded-full bg-white transition toggle-dot"></div>
                                </div>
                                <div class="ml-3 font-medium text-gray-800 dark:text-white/90 text-sm">Aktifkan Ucapan Selamat Ulang Tahun via WhatsApp</div>
                            </label>
                            <p class="mt-1 ml-13 text-xs text-gray-500">Jika diaktifkan, sistem akan mengirimkan ucapan selamat ulang tahun ke Guru dan Siswa setiap pukul 00.01 berdasarkan tanggal lahir yang terdaftar.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Template Ucapan Ulang Tahun Siswa</label>
                                <textarea name="birthday_greeting_siswa" rows="5"
                                    class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white text-sm"
                                    placeholder="🎂 Selamat Ulang Tahun, {nama}!&#10;&#10;Semoga panjang umur, sehat selalu, dan semakin berprestasi di sekolah. Teruslah semangat belajar ya! 🎉&#10;&#10;Salam hangat,&#10;{sekolah}">{{ $settings['birthday_greeting_siswa'] ?? '' }}</textarea>
                                <p class="mt-1 text-xs text-gray-500">Variabel: <code class="bg-gray-100 dark:bg-gray-700 px-1 rounded">{nama}</code>, <code class="bg-gray-100 dark:bg-gray-700 px-1 rounded">{sekolah}</code>, <code class="bg-gray-100 dark:bg-gray-700 px-1 rounded">{kelas}</code></p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Template Ucapan Ulang Tahun Guru/Karyawan</label>
                                <textarea name="birthday_greeting_guru" rows="5"
                                    class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white text-sm"
                                    placeholder="🎂 Selamat Ulang Tahun, Bapak/Ibu {nama}!&#10;&#10;Semoga panjang umur, sehat selalu, dan semakin sukses dalam mendidik generasi penerus bangsa. 🎉&#10;&#10;Salam hormat,&#10;{sekolah}">{{ $settings['birthday_greeting_guru'] ?? '' }}</textarea>
                                <p class="mt-1 text-xs text-gray-500">Variabel: <code class="bg-gray-100 dark:bg-gray-700 px-1 rounded">{nama}</code>, <code class="bg-gray-100 dark:bg-gray-700 px-1 rounded">{sekolah}</code>, <code class="bg-gray-100 dark:bg-gray-700 px-1 rounded">{nip}</code></p>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Tab Lisensi Aplikasi -->
                @if(config('app.mode') === 'self_hosted' && (auth()->user()->isSuperAdmin() || auth()->user()->isAdmin()))
                <div x-show="activeTab === 'license'" style="display: none;"
                    x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100" class="space-y-6">

                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 border-b border-gray-200 dark:border-gray-800 pb-2">
                        <i class="fas fa-key text-brand-500 mr-2"></i> Konfigurasi Lisensi
                    </h3>

                    <div class="mb-6 rounded-lg border-l-4 border-warning bg-warning/10 p-4">
                        <div class="flex items-start">
                            <i class="fas fa-exclamation-triangle text-warning mt-1 mr-3"></i>
                            <div>
                                <h4 class="font-medium text-warning">Peringatan</h4>
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                    Aplikasi berjalan dalam mode <span class="font-semibold">Self Hosted</span>. Harap masukkan <strong>License Key</strong> yang valid agar fitur-fitur utama dapat berfungsi. Lisensi divalidasi ke server pusat.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-6">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">License Key</label>
                                <input type="text" name="license_key"
                                    value="{{ config('app.license_key') }}"
                                    placeholder="XXXX-XXXX-XXXX-XXXX"
                                    class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white font-mono tracking-wider">
                                <p class="mt-1 text-xs text-gray-500">Masukkan kode lisensi yang diberikan oleh Provider Anda.</p>
                            </div>
                            
                            @php
                                $licenseService = app(\App\Services\LicenseService::class);
                                $licenseStatus = $licenseService->validate();
                            @endphp
                            
                            <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50">
                                <h4 class="mb-3 text-sm font-semibold text-gray-800 dark:text-white/90">Status Lisensi Saat Ini</h4>
                                
                                @if($licenseStatus && $licenseStatus['valid'])
                                    <div class="flex items-center gap-2 mb-2">
                                        <span class="inline-flex rounded-full bg-success/10 px-3 py-1 text-xs font-medium text-success">
                                            <i class="fas fa-check-circle mr-1"></i> Aktif
                                        </span>
                                    </div>
                                    <ul class="text-sm text-gray-600 dark:text-gray-400 space-y-1">
                                        <li><strong>Klien:</strong> {{ $licenseStatus['client_name'] ?? '-' }}</li>
                                        <li><strong>Berlaku s/d:</strong> {{ $licenseStatus['expired_at'] ?? 'Selamanya' }}</li>
                                        <li><strong>Max Sekolah:</strong> {{ ($licenseStatus['max_schools'] ?? 0) === 0 ? 'Unlimited' : $licenseStatus['max_schools'] }}</li>
                                        <li><strong>Max Siswa:</strong> {{ ($licenseStatus['max_students'] ?? 0) === 0 ? 'Unlimited' : $licenseStatus['max_students'] }}</li>
                                        <li><strong>Max Guru:</strong> {{ ($licenseStatus['max_teachers'] ?? 0) === 0 ? 'Unlimited' : $licenseStatus['max_teachers'] }}</li>
                                        <li><strong>Max Bot User:</strong> {{ ($licenseStatus['max_bot_users'] ?? 0) === 0 ? 'Unlimited' : $licenseStatus['max_bot_users'] }}</li>
                                    </ul>
                                @else
                                    <div class="flex items-center gap-2 mb-2">
                                        <span class="inline-flex rounded-full bg-danger/10 px-3 py-1 text-xs font-medium text-danger">
                                            <i class="fas fa-times-circle mr-1"></i> Tidak Valid / Expired
                                        </span>
                                    </div>
                                    <p class="text-sm text-danger mt-1">{{ $licenseStatus['message'] ?? 'Lisensi gagal diverifikasi. Pastikan License Key benar.' }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Tab Lokasi & Geofencing (Mobile) -->
                <div x-show="activeTab === 'geofence'"
                    x-effect="if (activeTab === 'geofence') { setTimeout(() => { if (window.initGeofenceMap) window.initGeofenceMap(); }, 100); }"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="space-y-6">

                    <div class="border-b border-gray-200 dark:border-gray-800 pb-4">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
                                    Pengaturan Lokasi & Geofencing Presensi Mobile
                                </h3>
                                <p class="text-sm text-gray-500 mt-1">
                                    Batasi absensi via aplikasi mobile Android agar hanya dapat dilakukan jika pengguna berada di dalam radius area sekolah.
                                </p>
                            </div>
                            <div class="flex items-center">
                                <label class="flex items-center cursor-pointer select-none">
                                    <div class="relative">
                                        <input type="checkbox" id="geofence_enabled" name="geofence_enabled" value="true" class="sr-only"
                                            {{ ($settings['geofence_enabled'] ?? 'false') === 'true' ? 'checked' : '' }}>
                                        <div class="block h-6 w-10 rounded-full bg-gray-300 dark:bg-gray-600 toggle-bg transition"></div>
                                        <div class="dot absolute left-1 top-1 h-4 w-4 rounded-full bg-white transition toggle-dot"></div>
                                    </div>
                                    <span class="ml-3 font-medium text-gray-800 dark:text-white/90 text-sm">
                                        Aktifkan Geofence
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <!-- Left: Inputs & GPS Helper -->
                        <div class="lg:col-span-5 space-y-5">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Latitude Titik Sekolah <span class="text-danger">*</span>
                                </label>
                                <div class="relative">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 dark:text-gray-500">
                                        <i class="fas fa-map-marker-alt text-brand-500 text-sm"></i>
                                    </div>
                                    <input type="text" id="school_latitude" name="school_latitude"
                                        value="{{ $settings['school_latitude'] ?? '-6.175392' }}"
                                        placeholder="-6.175392"
                                        class="w-full rounded-lg border border-gray-200 bg-transparent pl-10 pr-4 py-2.5 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white text-sm font-mono">
                                </div>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Longitude Titik Sekolah <span class="text-danger">*</span>
                                </label>
                                <div class="relative">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 dark:text-gray-500">
                                        <i class="fas fa-compass text-brand-500 text-sm"></i>
                                    </div>
                                    <input type="text" id="school_longitude" name="school_longitude"
                                        value="{{ $settings['school_longitude'] ?? '106.827153' }}"
                                        placeholder="106.827153"
                                        class="w-full rounded-lg border border-gray-200 bg-transparent pl-10 pr-4 py-2.5 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white text-sm font-mono">
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Radius Toleransi Jarak (Meter) <span class="text-danger">*</span>
                                    </label>
                                    <span id="radius_display" class="inline-flex items-center rounded-full bg-brand-500/10 px-2.5 py-0.5 text-xs font-semibold text-brand-500">
                                        {{ $settings['geofence_radius'] ?? '100' }} m
                                    </span>
                                </div>
                                <div class="relative">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 dark:text-gray-500">
                                        <i class="fas fa-bullseye text-brand-500 text-sm"></i>
                                    </div>
                                    <input type="number" id="geofence_radius" name="geofence_radius" min="10" max="5000" step="5"
                                        value="{{ $settings['geofence_radius'] ?? '100' }}"
                                        class="w-full rounded-lg border border-gray-200 bg-transparent pl-10 pr-4 py-2.5 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white text-sm">
                                </div>
                                <div class="flex items-center gap-1.5 mt-2">
                                    <span class="text-xs text-gray-400 mr-1">Preset Cepat:</span>
                                    <button type="button" onclick="setRadius(50)" class="px-2 py-0.5 rounded border border-gray-200 text-xs text-gray-600 hover:border-brand-500 hover:text-brand-500 dark:border-gray-700 dark:text-gray-300 transition">50m</button>
                                    <button type="button" onclick="setRadius(100)" class="px-2 py-0.5 rounded border border-gray-200 text-xs text-gray-600 hover:border-brand-500 hover:text-brand-500 dark:border-gray-700 dark:text-gray-300 transition">100m</button>
                                    <button type="button" onclick="setRadius(200)" class="px-2 py-0.5 rounded border border-gray-200 text-xs text-gray-600 hover:border-brand-500 hover:text-brand-500 dark:border-gray-700 dark:text-gray-300 transition">200m</button>
                                    <button type="button" onclick="setRadius(500)" class="px-2 py-0.5 rounded border border-gray-200 text-xs text-gray-600 hover:border-brand-500 hover:text-brand-500 dark:border-gray-700 dark:text-gray-300 transition">500m</button>
                                </div>
                                <p class="mt-1.5 text-xs text-gray-500">
                                    Jarak maksimal (dalam meter) dari titik pusat sekolah yang diperbolehkan untuk melakukan absensi mobile.
                                </p>
                            </div>

                            <!-- Action buttons -->
                            <div class="pt-1 flex flex-col sm:flex-row gap-2">
                                <button type="button" id="btn-get-current-loc"
                                    style="background-color: #059669; color: #ffffff;"
                                    class="flex-1 inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-xs font-semibold hover:opacity-95 transition shadow-sm">
                                    <i class="fas fa-crosshairs text-sm"></i> Ambil Lokasi Saya Saat Ini
                                </button>
                                <a id="btn-open-gmaps" href="https://maps.google.com/?q={{ $settings['school_latitude'] ?? '-6.175392' }},{{ $settings['school_longitude'] ?? '106.827153' }}" target="_blank"
                                    class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition shadow-sm">
                                    <i class="fas fa-external-link-alt text-brand-500"></i> Buka Google Maps
                                </a>
                            </div>

                            <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3.5 dark:border-amber-900/30 dark:bg-amber-900/10">
                                <div class="flex gap-2.5 text-amber-800 dark:text-amber-300 text-xs leading-relaxed">
                                    <i class="fas fa-info-circle text-amber-600 dark:text-amber-400 mt-0.5"></i>
                                    <div>
                                        <strong>Petunjuk Peta:</strong> Anda dapat menggeser (drag) pin merah pada peta di samping atau mengklik area peta untuk menentukan titik koordinat sekolah secara presisi.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Interactive Leaflet Map -->
                        <div class="lg:col-span-7 flex flex-col">
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Visualisasi Area Radius Sekolah
                                </label>
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    <i class="fas fa-hand-pointer text-brand-500 mr-1"></i> Klik atau geser pin merah untuk atur titik
                                </span>
                            </div>
                            <div class="relative w-full rounded-xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-inner bg-gray-100 dark:bg-gray-900" style="height: 420px; min-height: 420px;">
                                <div id="geofence-map" style="height: 100%; width: 100%; min-height: 420px; z-index: 1;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab Waktu & Absensi Sholat -->
                <div x-show="activeTab === 'prayer'" x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="space-y-6">

                    @php
                        $rawActive = $settings['prayer_active_list'] ?? '["dhuha", "dzuhur", "ashar"]';
                        $activePrayers = is_array($rawActive) ? $rawActive : (json_decode($rawActive, true) ?: ['dhuha', 'dzuhur', 'ashar']);
                        $activePrayers = array_map('strtolower', $activePrayers);
                        $prayerEnabled = ($settings['prayer_enabled'] ?? 'true') !== 'false';
                    @endphp

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-gray-200 dark:border-gray-800 pb-4">
                        <div class="max-w-2xl">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 flex items-center gap-2">
                                <i class="fas fa-mosque text-emerald-500"></i> Pengaturan Waktu & Absensi Sholat
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                Perhitungan jadwal sholat otomatis dihitung berdasar koordinat latitude & longitude sekolah menggunakan hisab astronomi standar Kementerian Agama RI.
                            </p>
                        </div>
                        <label for="prayer_enabled" class="flex items-center justify-between sm:justify-start gap-3 bg-gray-50 dark:bg-gray-800/60 hover:bg-gray-100 dark:hover:bg-gray-800/80 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 cursor-pointer select-none shrink-0 transition shadow-xs">
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">Aktifkan Absensi Sholat</span>
                            <div class="relative">
                                <input type="checkbox" id="prayer_enabled" name="prayer_enabled" value="true" class="sr-only" {{ $prayerEnabled ? 'checked' : '' }}>
                                <div class="block h-6 w-10 rounded-full bg-gray-300 dark:bg-gray-600 toggle-bg toggle-bg-emerald transition"></div>
                                <div class="dot absolute left-1 top-1 h-4 w-4 rounded-full bg-white transition toggle-dot"></div>
                            </div>
                        </label>
                    </div>

                    <!-- Live Preview Jadwal Sholat Hari Ini -->
                    @if(isset($prayerSchedule))
                    <div class="rounded-2xl border border-emerald-200 bg-gradient-to-r from-emerald-50/70 via-teal-50/40 to-emerald-50/70 p-5 dark:border-emerald-900/40 dark:from-emerald-950/20 dark:via-gray-900 dark:to-emerald-950/20">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <span class="flex h-3 w-3 relative">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
                                </span>
                                <h4 class="text-sm font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                                    Live Hisab Jadwal Sholat Hari Ini ({{ now()->translatedFormat('l, d F Y') }})
                                </h4>
                            </div>
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                Koordinat: {{ $prayerSchedule['settings']['latitude'] }}, {{ $prayerSchedule['settings']['longitude'] }} ({{ $prayerSchedule['settings']['timezone'] }})
                            </span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
                            @foreach([
                                'subuh' => ['Subuh', 'fas fa-cloud-moon'],
                                'terbit' => ['Terbit', 'fas fa-sun'],
                                'dhuha' => ['Dhuha', 'fas fa-sun'],
                                'dzuhur' => ['Dzuhur / Jumat', 'fas fa-cloud-sun'],
                                'ashar' => ['Ashar', 'fas fa-cloud-sun'],
                                'maghrib' => ['Maghrib', 'fas fa-sunset'],
                                'isya' => ['Isya', 'fas fa-moon']
                            ] as $key => [$label, $icon])
                                <div class="rounded-xl bg-white dark:bg-gray-800 p-3 text-center border {{ in_array($key, $activePrayers) ? 'border-emerald-300 dark:border-emerald-700 shadow-xs' : 'border-gray-200 dark:border-gray-700 opacity-60' }}">
                                    <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1 flex items-center justify-center gap-1.5">
                                        <i class="{{ $icon }} text-emerald-600 dark:text-emerald-400"></i> {{ $label }}
                                    </p>
                                    <p class="text-lg font-bold font-mono text-gray-900 dark:text-white">
                                        {{ $prayerSchedule[$key] ?? '--:--' }}
                                    </p>
                                    @if(in_array($key, $activePrayers))
                                        <span class="inline-block mt-1 text-[10px] font-semibold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-500/10 px-1.5 py-0.5 rounded">Aktif Absen</span>
                                    @else
                                        <span class="inline-block mt-1 text-[10px] font-medium text-gray-400 bg-gray-100 dark:bg-gray-700 px-1.5 py-0.5 rounded">Nonaktif</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Kolom Kiri: Sholat yang Diaktifkan & Window Absen -->
                        <div class="space-y-6">
                            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900/50 shadow-xs">
                                <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-3 flex items-center gap-2">
                                    <i class="fas fa-check-double text-brand-500"></i> Sholat yang Diikutsertakan Absen
                                </h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">Centang sholat yang ingin diberlakukan absensinya di sekolah:</p>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                    @foreach([
                                        'dhuha'   => 'Sholat Dhuha',
                                        'dzuhur'  => 'Dzuhur / Jumat',
                                        'ashar'   => 'Sholat Ashar',
                                        'subuh'   => 'Sholat Subuh',
                                        'maghrib' => 'Sholat Maghrib',
                                        'isya'    => 'Sholat Isya',
                                    ] as $pKey => $pTitle)
                                        <label class="flex items-center gap-2.5 p-3 rounded-lg border border-gray-200 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition">
                                            <input type="checkbox" name="prayer_active_list[]" value="{{ $pKey }}"
                                                {{ in_array($pKey, $activePrayers) ? 'checked' : '' }}
                                                class="rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900">
                                            <span class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $pTitle }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900/50 shadow-xs">
                                <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-3 flex items-center gap-2">
                                    <i class="fas fa-clock text-amber-500"></i> Rentang Waktu Scanner (*Attendance Window*)
                                </h4>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Buka Sebelum (Menit)</label>
                                        <input type="number" name="prayer_window_before" min="0" max="120"
                                            value="{{ $settings['prayer_window_before'] ?? '15' }}"
                                            class="w-full rounded-lg border border-gray-200 bg-transparent px-3 py-2 text-sm outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                        <span class="text-[11px] text-gray-400 mt-1 block">Contoh: 15 mnt sebelum waktu sholat</span>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Tutup Setelah (Menit)</label>
                                        <input type="number" name="prayer_window_after" min="5" max="180"
                                            value="{{ $settings['prayer_window_after'] ?? '45' }}"
                                            class="w-full rounded-lg border border-gray-200 bg-transparent px-3 py-2 text-sm outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                        <span class="text-[11px] text-gray-400 mt-1 block">Contoh: 45 mnt setelah waktu sholat</span>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Toleransi Tepat Waktu</label>
                                        <input type="number" name="prayer_ontime_tolerance" min="0" max="60"
                                            value="{{ $settings['prayer_ontime_tolerance'] ?? '15' }}"
                                            class="w-full rounded-lg border border-gray-200 bg-transparent px-3 py-2 text-sm outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                        <span class="text-[11px] text-gray-400 mt-1 block">Lewat menit ini status = Terlambat</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Kolom Kanan: Pengaturan Offset & Ihtiyat -->
                        <div class="space-y-6">
                            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900/50 shadow-xs">
                                <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-3 flex items-center gap-2">
                                    <i class="fas fa-sliders-h text-purple-500"></i> Pengaturan Offset Waktu Sholat & Ihtiyat
                                </h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">
                                    Kementerian Agama RI menggunakan standar **Ihtiyat +2 menit** sebagai pengaman hisab astronomi. Anda dapat menyesuaikan per-sholat jika terdapat selisih menit dengan jadwal lokal:
                                </p>

                                <div class="mb-4">
                                    <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Ihtiyat Global (Standar Pengaman Kemenag)</label>
                                    <div class="flex items-center gap-2">
                                        <input type="number" name="prayer_ihtiyat_minutes" min="0" max="10"
                                            value="{{ $settings['prayer_ihtiyat_minutes'] ?? '2' }}"
                                            class="w-32 rounded-lg border border-gray-200 bg-transparent px-3 py-2 text-sm outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                        <span class="text-xs text-gray-500">Menit (otomatis ditambahkan ke seluruh waktu sholat)</span>
                                    </div>
                                </div>

                                <div class="border-t border-gray-100 dark:border-gray-800 pt-3">
                                    <p class="text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2.5">Offset Tambahan per Sholat (Opsional, +/- Menit):</p>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                        @foreach([
                                            'dhuha'   => 'Offset Dhuha',
                                            'dzuhur'  => 'Offset Dzuhur',
                                            'ashar'   => 'Offset Ashar',
                                            'subuh'   => 'Offset Subuh',
                                            'maghrib' => 'Offset Maghrib',
                                            'isya'    => 'Offset Isya',
                                        ] as $offKey => $offLabel)
                                            <div>
                                                <label class="mb-1 block text-[11px] font-medium text-gray-600 dark:text-gray-400">{{ $offLabel }}</label>
                                                <input type="number" name="prayer_offset_{{ $offKey }}"
                                                    value="{{ $settings['prayer_offset_' . $offKey] ?? '0' }}"
                                                    class="w-full rounded-lg border border-gray-200 bg-transparent px-2.5 py-1.5 text-xs outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-xl border border-blue-200 bg-blue-50/40 p-4 dark:border-blue-900/30 dark:bg-blue-900/10">
                                <div class="flex gap-2.5 text-blue-900 dark:text-blue-300 text-xs leading-relaxed">
                                    <i class="fas fa-lightbulb text-blue-600 dark:text-blue-400 mt-0.5"></i>
                                    <div>
                                        <strong>Petunjuk Scanner Sholat:</strong> Daftarkan perangkat RFID di menu <a href="{{ route('devices.index') }}" class="underline font-semibold hover:text-brand-600">Manajemen Device</a> dengan memilih fungsi <strong>"Scanner Sholat"</strong>. Masukkan API Key perangkat tersebut pada firmware alat di musholla/masjid. Kartu yang di-tap di alat tersebut akan langsung diproses sebagai absensi sholat sesuai jadwal hisab di atas.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @php
                        $reminderEnabled = ($settings['prayer_reminder_enabled'] ?? 'false') === 'true';
                        $defaultReminderList = ['tahajud', 'subuh', 'dhuha', 'dzuhur', 'ashar', 'maghrib', 'isya'];
                        $rawReminderList = $settings['prayer_reminder_list'] ?? null;
                        $reminderPrayers = $rawReminderList !== null
                            ? (is_array($rawReminderList) ? $rawReminderList : (json_decode($rawReminderList, true) ?? []))
                            : $defaultReminderList;
                        $reminderPrayers = array_map('strtolower', $reminderPrayers);
                        $reminderMinutesBefore = (int) ($settings['prayer_reminder_minutes_before'] ?? 5);
                        $reminderTahajudTime = $settings['prayer_reminder_tahajud_time'] ?? '03:00';
                    @endphp

                    <!-- Pengingat Sholat 5 Waktu, Tahajud & Dhuha ke Grup WhatsApp Kelas -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900/50 shadow-xs space-y-5">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-gray-100 dark:border-gray-800 pb-4">
                            <div>
                                <h4 class="text-base font-semibold text-gray-800 dark:text-white/90 flex items-center gap-2">
                                    <i class="fab fa-whatsapp text-emerald-500"></i> Pengingat Sholat 5 Waktu, Tahajud &amp; Dhuha ke Grup Kelas
                                </h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    Kirim pesan pengingat waktu sholat secara otomatis ke grup WhatsApp masing-masing kelas berdasarkan jadwal hisab sekolah &amp; jam custom Tahajud.
                                </p>
                            </div>
                            <label for="prayer_reminder_enabled" class="flex items-center justify-between sm:justify-start gap-3 bg-gray-50 dark:bg-gray-800/60 hover:bg-gray-100 dark:hover:bg-gray-800/80 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 cursor-pointer select-none shrink-0 transition shadow-xs">
                                <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">Aktifkan Pengingat Grup</span>
                                <div class="relative">
                                    <input type="checkbox" id="prayer_reminder_enabled" name="prayer_reminder_enabled" value="true" class="sr-only" {{ $reminderEnabled ? 'checked' : '' }}>
                                    <div class="block h-6 w-10 rounded-full bg-gray-300 dark:bg-gray-600 toggle-bg toggle-bg-emerald transition"></div>
                                    <div class="dot absolute left-1 top-1 h-4 w-4 rounded-full bg-white transition toggle-dot"></div>
                                </div>
                            </label>
                        </div>

                        <input type="hidden" name="prayer_reminder_list_submitted" value="1">

                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                            <div class="lg:col-span-7">
                                <label class="mb-2 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">
                                    Waktu Sholat yang Dikirim Pengingatnya
                                </label>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                    @foreach([
                                        'tahajud' => 'Sholat Tahajud',
                                        'subuh'   => 'Sholat Subuh',
                                        'dhuha'   => 'Sholat Dhuha',
                                        'dzuhur'  => 'Dzuhur / Jumat',
                                        'ashar'   => 'Sholat Ashar',
                                        'maghrib' => 'Sholat Maghrib',
                                        'isya'    => 'Sholat Isya',
                                    ] as $remKey => $remTitle)
                                        <label class="flex items-center gap-2.5 p-3 rounded-lg border border-gray-200 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition">
                                            <input type="checkbox" name="prayer_reminder_list[]" value="{{ $remKey }}"
                                                {{ in_array($remKey, $reminderPrayers) ? 'checked' : '' }}
                                                class="rounded border-gray-300 text-emerald-500 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-900">
                                            <span class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $remTitle }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="lg:col-span-5 space-y-4">
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">
                                        Waktu Sholat Tahajud (Custom)
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <input type="time" name="prayer_reminder_tahajud_time"
                                            value="{{ $reminderTahajudTime }}"
                                            class="w-36 rounded-lg border border-gray-200 bg-transparent px-3 py-2 text-sm outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                        <span class="text-xs text-gray-500 dark:text-gray-400">Jam sholat Tahajud khusus sekolah ini (default 03:00)</span>
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">
                                        Waktu Pengiriman (Menit Sebelum Masuk Waktu)
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <input type="number" name="prayer_reminder_minutes_before" min="0" max="60"
                                            value="{{ $reminderMinutesBefore }}"
                                            class="w-28 rounded-lg border border-gray-200 bg-transparent px-3 py-2 text-sm outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                        <span class="text-xs text-gray-500 dark:text-gray-400">Menit sebelum waktu sholat (isi 0 untuk tepat waktu)</span>
                                    </div>
                                </div>

                                <div class="rounded-xl border {{ ($waGroupClassCount ?? 0) > 0 ? 'border-emerald-200 bg-emerald-50/40 dark:border-emerald-900/30 dark:bg-emerald-900/10' : 'border-amber-200 bg-amber-50/40 dark:border-amber-900/30 dark:bg-amber-900/10' }} p-3.5 text-xs leading-relaxed">
                                    @if(($waGroupClassCount ?? 0) > 0)
                                        <span class="text-emerald-800 dark:text-emerald-300">
                                            <i class="fas fa-check-circle mr-1"></i>
                                            Terdapat <strong>{{ $waGroupClassCount }} grup WhatsApp kelas</strong> aktif yang terhubung dan siap menerima pengingat sholat.
                                        </span>
                                    @else
                                        <span class="text-amber-800 dark:text-amber-300">
                                            <i class="fas fa-exclamation-triangle mr-1"></i>
                                            Belum ada kelas dengan <strong>ID Grup WhatsApp</strong> aktif. Atur di menu <a href="{{ route('kelas.index') }}" class="underline font-semibold">Data Kelas</a> agar pengingat dapat terkirim.
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-gray-100 dark:border-gray-800 pt-4">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-2">
                                <label for="prayer_reminder_template" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">
                                    Template Pesan Pengingat Sholat (Opsional — Kustom)
                                </label>
                                @if(Route::has('settings.templates.index'))
                                    <a href="{{ route('settings.templates.index') }}" class="text-xs font-medium text-brand-500 hover:underline">
                                        <i class="fas fa-comments mr-1"></i> Atau kelola multi-variasi di Template Pesan
                                    </a>
                                @endif
                            </div>
                            <textarea id="prayer_reminder_template" name="prayer_reminder_template" rows="6"
                                class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2.5 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white text-sm font-mono"
                                placeholder="🕌 *WAKTU {sholat_upper}*&#10;&#10;Assalamu'alaikum Wr. Wb.&#10;Yth. Siswa/i &amp; Wali Kelas *{kelas}*,&#10;&#10;{keterangan_waktu}&#10;&#10;Mari hentikan aktivitas sejenak untuk menunaikan sholat berjamaah tepat waktu. 🤲">{{ $settings['prayer_reminder_template'] ?? '' }}</textarea>
                            <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                                Kosongkan untuk menggunakan template default sistem (atau variasi di menu <strong>Template Pesan</strong>). Variabel tersedia:
                                <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">{sholat}</code>,
                                <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">{sholat_upper}</code>,
                                <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">{waktu}</code>,
                                <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">{jam}</code>,
                                <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">{zona_waktu}</code>,
                                <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">{kelas}</code>,
                                <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">{tanggal}</code>,
                                <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">{menit}</code>,
                                <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">{keterangan_waktu}</code>,
                                <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">{nama_sekolah}</code>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="mt-8 border-t border-gray-200 pt-6 dark:border-gray-800">
                    <button type="submit"
                        class="flex w-full md:w-auto items-center justify-center gap-2 rounded-lg bg-brand-500 px-6 py-3 font-medium text-white hover:bg-brand-600 transition">
                        <i class="fas fa-save"></i> Simpan Pengaturan
                    </button>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        /* Custom Toggle Switch Styles */
        .toggle-bg {
            transition: background-color 0.2s ease;
        }

        input:checked~.toggle-bg {
            background-color: #3C50E0 !important;
            /* brand-500 */
        }

        input:checked~.toggle-bg-emerald {
            background-color: #10B981 !important;
            /* emerald-500 */
        }

        .toggle-dot {
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.25);
            transition: transform 0.2s ease;
        }

        input:checked~.toggle-dot {
            transform: translateX(100%) !important;
        }

        #geofence-map {
            height: 420px !important;
            min-height: 420px !important;
            width: 100% !important;
        }

        .leaflet-container {
            height: 100% !important;
            width: 100% !important;
            font-family: inherit;
        }

        @keyframes geofence-pulse {
            0% { transform: scale(0.9); opacity: 0.7; }
            50% { transform: scale(1.3); opacity: 0.2; }
            100% { transform: scale(0.9); opacity: 0.7; }
        }

        .geofence-pulse-ring {
            animation: geofence-pulse 2s infinite ease-in-out;
        }
    </style>
@endpush

@push('scripts')
    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Logo preview
        document.getElementById('logo-input')?.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    document.getElementById('logo-preview').src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });

        // Kop Surat preview
        document.getElementById('kop-input')?.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    document.getElementById('kop-preview').src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });

        // Geofence Map Integration
        let map = null;
        let marker = null;
        let circle = null;

        window.setRadius = function(r) {
            const input = document.getElementById('geofence_radius');
            if (input) {
                input.value = r;
                input.dispatchEvent(new Event('input'));
            }
        };

        window.initGeofenceMap = function() {
            const mapContainer = document.getElementById('geofence-map');
            if (!mapContainer) return;

            if (typeof L === 'undefined') {
                setTimeout(window.initGeofenceMap, 200);
                return;
            }

            let lat = parseFloat(document.getElementById('school_latitude')?.value) || -6.175392;
            let lng = parseFloat(document.getElementById('school_longitude')?.value) || 106.827153;
            let radius = parseFloat(document.getElementById('geofence_radius')?.value) || 100;

            if (!map) {
                map = L.map('geofence-map', {
                    center: [lat, lng],
                    zoom: 16,
                    scrollWheelZoom: true
                });

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(map);

                // Modern SVG Pin (Self-contained, no external png dependency)
                const pinHtml = `
                    <div style="position: relative; width: 34px; height: 34px; display: flex; align-items: center; justify-content: center;">
                        <div class="geofence-pulse-ring" style="position: absolute; width: 34px; height: 34px; background: rgba(239, 68, 68, 0.4); border-radius: 50%;"></div>
                        <div style="position: absolute; top: 0; left: 7px; width: 20px; height: 20px; background: #DC2626; border: 2.5px solid #FFFFFF; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); box-shadow: 0 3px 6px rgba(0,0,0,0.35);">
                            <div style="position: absolute; top: 3.5px; left: 3.5px; width: 7px; height: 7px; background: #FFFFFF; border-radius: 50%;"></div>
                        </div>
                    </div>
                `;
                const customPinIcon = L.divIcon({
                    html: pinHtml,
                    className: '',
                    iconSize: [34, 34],
                    iconAnchor: [17, 34],
                    popupAnchor: [0, -34]
                });

                marker = L.marker([lat, lng], { draggable: true, icon: customPinIcon }).addTo(map);
                marker.bindPopup("<b>Titik Pusat Sekolah</b><br><span style='font-size:11px;color:#666;'>Geser pin untuk ubah lokasi</span>");

                circle = L.circle([lat, lng], {
                    color: '#3C50E0',
                    fillColor: '#3C50E0',
                    fillOpacity: 0.2,
                    weight: 2,
                    radius: radius
                }).addTo(map);

                marker.on('drag', function(e) {
                    const pos = e.latlng;
                    document.getElementById('school_latitude').value = pos.lat.toFixed(6);
                    document.getElementById('school_longitude').value = pos.lng.toFixed(6);
                    circle.setLatLng(pos);
                    updateGmapsLink(pos.lat, pos.lng);
                });

                map.on('click', function(e) {
                    const pos = e.latlng;
                    marker.setLatLng(pos);
                    circle.setLatLng(pos);
                    document.getElementById('school_latitude').value = pos.lat.toFixed(6);
                    document.getElementById('school_longitude').value = pos.lng.toFixed(6);
                    updateGmapsLink(pos.lat, pos.lng);
                });
            }

            setTimeout(() => {
                if (map) {
                    map.invalidateSize();
                    map.setView([lat, lng], 16);
                    if (marker) marker.setLatLng([lat, lng]);
                    if (circle) {
                        circle.setLatLng([lat, lng]);
                        circle.setRadius(radius);
                    }
                }
            }, 100);
        };

        function updateGmapsLink(lat, lng) {
            const btn = document.getElementById('btn-open-gmaps');
            if (btn) {
                btn.href = `https://maps.google.com/?q=${lat},${lng}`;
            }
        }

        // Event listener for inputs
        document.getElementById('school_latitude')?.addEventListener('input', function() {
            let lat = parseFloat(this.value);
            let lng = parseFloat(document.getElementById('school_longitude')?.value);
            if (!isNaN(lat) && !isNaN(lng) && marker && circle && map) {
                marker.setLatLng([lat, lng]);
                circle.setLatLng([lat, lng]);
                map.panTo([lat, lng]);
                updateGmapsLink(lat, lng);
            }
        });

        document.getElementById('school_longitude')?.addEventListener('input', function() {
            let lat = parseFloat(document.getElementById('school_latitude')?.value);
            let lng = parseFloat(this.value);
            if (!isNaN(lat) && !isNaN(lng) && marker && circle && map) {
                marker.setLatLng([lat, lng]);
                circle.setLatLng([lat, lng]);
                map.panTo([lat, lng]);
                updateGmapsLink(lat, lng);
            }
        });

        document.getElementById('geofence_radius')?.addEventListener('input', function() {
            let r = parseFloat(this.value) || 100;
            const display = document.getElementById('radius_display');
            if (display) display.textContent = r + ' m';
            if (circle) {
                circle.setRadius(r);
            }
        });

        // GPS Current Location Button
        document.getElementById('btn-get-current-loc')?.addEventListener('click', function() {
            const btn = this;
            if (!navigator.geolocation) {
                alert('Browser Anda tidak mendukung deteksi lokasi (Geolocation).');
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mendeteksi Lokasi...';

            navigator.geolocation.getCurrentPosition(
                function(pos) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-crosshairs text-sm"></i> Ambil Lokasi Saya Saat Ini';

                    const lat = pos.coords.latitude.toFixed(6);
                    const lng = pos.coords.longitude.toFixed(6);

                    document.getElementById('school_latitude').value = lat;
                    document.getElementById('school_longitude').value = lng;

                    if (window.initGeofenceMap) {
                        window.initGeofenceMap();
                    }
                    updateGmapsLink(lat, lng);
                },
                function(err) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-crosshairs text-sm"></i> Ambil Lokasi Saya Saat Ini';
                    alert('Gagal mendapatkan lokasi GPS: ' + err.message + '. Pastikan izin akses lokasi aktif pada browser.');
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });
    </script>
@endpush