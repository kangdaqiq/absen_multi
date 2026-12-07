@extends('layouts.app')

@php
    $school = auth()->user()->school ?? null;
    $labelKaryawan = $school?->employeeLabel() ?? 'Guru';
    $labelNIP = $school?->nipLabel() ?? 'NIP';
    // Info kuota bot (hanya untuk non-superadmin)
    $botEnabled  = $school?->bot_enabled ?? false;
    $botLimit    = $school?->bot_user_limit ?? 0;
    $botCount    = $school?->botAccessCount() ?? 0;
    $showBotCol  = $school && $botEnabled && $school->wa_enabled;
@endphp

@section('title', 'Data ' . $labelKaryawan)

@section('content')
<x-page-header 
    :title="'Data ' . $labelKaryawan" 
    subtitle="Kelola data pendidik, tenaga kependidikan, NIP, dan hak akses" 
    icon="fas fa-chalkboard-teacher"
    x-data="{}">
    <div class="flex flex-wrap gap-2">
        <button @click="$dispatch('open-modal', 'modalImportGuru')" class="inline-flex items-center justify-center gap-2.5 rounded-lg bg-success-500 px-4 py-2 text-center font-medium text-white hover:bg-success-600 transition shadow-xs">
            <i class="fas fa-file-excel"></i> Import Excel
        </button>
        <a href="{{ route('guru.export', request()->query()) }}" class="inline-flex items-center justify-center gap-2.5 rounded-lg bg-emerald-600 px-4 py-2 text-center font-medium text-white hover:bg-emerald-700 transition shadow-xs">
            <i class="fas fa-file-export"></i> Export Excel
        </a>
        <button @click="$dispatch('open-modal', 'modalTambahGuru')" class="inline-flex items-center justify-center gap-2.5 rounded-lg bg-brand-500 px-4 py-2 text-center font-medium text-white hover:bg-brand-600 transition shadow-xs">
            <i class="fas fa-plus"></i> Tambah {{ $labelKaryawan }}
        </button>
    </div>
</x-page-header>

<div class="rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-dark">
    {{-- Alert Success / Error --}}
    @if(session('success'))
        <div class="m-5 flex items-start gap-3 rounded-xl border border-success-200 bg-success-50 px-4 py-3 dark:border-success-500/20 dark:bg-success-500/10">
            <div class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-success-500 text-white">
                <i class="fas fa-check text-xs"></i>
            </div>
            <p class="text-sm font-medium text-success-800 dark:text-success-400">{{ session('success') }}</p>
        </div>
    @endif
    @if(session('error'))
        <div class="m-5 flex items-start gap-3 rounded-xl border border-error-200 bg-error-50 px-4 py-3 dark:border-error-500/20 dark:bg-error-500/10">
            <div class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-error-500 text-white">
                <i class="fas fa-exclamation text-xs"></i>
            </div>
            <p class="text-sm font-medium text-error-800 dark:text-error-400">{!! session('error') !!}</p>
        </div>
    @endif
    <!-- Header & Search -->
    <div class="flex flex-col sm:flex-row justify-between items-center px-5 py-4 border-b border-gray-200 dark:border-gray-800 gap-4">
        <h4 class="font-semibold text-gray-800 dark:text-white/90">Tabel Data {{ $labelKaryawan }}</h4>
        
        <form action="{{ route('guru.index') }}" method="GET" class="relative w-full sm:w-64">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari {{ $labelKaryawan }}..." 
                oninput="clearTimeout(this.delay); this.delay = setTimeout(() => { this.form.submit() }, 500);"
                class="w-full rounded-lg border border-gray-200 bg-transparent py-2 pl-4 pr-10 text-sm outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:focus:border-brand-500 text-gray-800 dark:text-white/90">
            <button type="submit" class="absolute right-0 top-0 h-full px-3 text-gray-500 hover:text-brand-500 dark:text-gray-400">
                <i class="fas fa-search"></i>
            </button>
        </form>
    </div>

    <div class="max-w-full overflow-x-auto">
        <table class="w-full table-auto">
            <thead>
                <tr class="bg-gray-50 text-left dark:bg-gray-800/50 text-gray-800 dark:text-white/90 font-medium text-sm">
                    <th class="px-4 py-4 xl:pl-6">No</th>
                    <th class="px-4 py-4">Nama</th>
                    <th class="px-4 py-4">{{ $labelNIP }}</th>
                    <th class="px-4 py-4">No WhatsApp</th>
                    <th class="px-4 py-4 text-center">Shift Default</th>
                    <th class="px-4 py-4 text-center">Tgl. Lahir</th>
                    <th class="px-4 py-4 text-center">UID RFID</th>
                    <th class="px-4 py-4 text-center">ID Finger</th>
                    @if($showBotCol)
                    <th class="px-4 py-4 text-center">Bot WA</th>
                    @endif
                    <th class="px-4 py-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-sm">
                @forelse ($guru as $g)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                        <td class="border-b border-gray-100 px-4 py-4 dark:border-gray-800 xl:pl-6">
                            <p class="text-gray-500 dark:text-gray-400">{{ $loop->iteration + $guru->firstItem() - 1 }}</p>
                        </td>
                        <td class="border-b border-gray-100 px-4 py-4 dark:border-gray-800">
                            <div class="flex items-center gap-3">
                                <img src="{{ $g->foto_url }}" alt="{{ $g->nama }}" class="w-9 h-9 rounded-full object-cover border border-gray-200 dark:border-gray-700 shrink-0">
                                <div>
                                    <p class="font-medium text-gray-800 dark:text-white/90">{{ $g->nama }}</p>
                                    @if($g->is_global_report || $g->is_teacher_report)
                                        <div class="flex flex-wrap gap-1 mt-1">
                                            @if($g->is_global_report)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300" title="Terima Laporan Global Siswa">
                                                    Laporan Global
                                                </span>
                                            @endif
                                            @if($g->is_teacher_report)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300" title="Terima Laporan Absensi Guru">
                                                    Laporan Guru
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="border-b border-gray-100 px-4 py-4 dark:border-gray-800">
                            <p class="text-gray-500 dark:text-gray-400">{{ $g->nip ?: '-' }}</p>
                        </td>
                        <td class="border-b border-gray-100 px-4 py-4 dark:border-gray-800">
                            <p class="text-gray-500 dark:text-gray-400">{{ $g->no_wa ?: '-' }}</p>
                        </td>
                        <td class="border-b border-gray-100 px-4 py-4 dark:border-gray-800 text-center whitespace-nowrap">
                            @if($g->defaultShift)
                                <span class="inline-flex items-center gap-1 font-mono text-xs font-semibold px-2.5 py-1 rounded-full bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                                    <i class="far fa-clock text-[10px]"></i> {{ $g->defaultShift->kode_shift ?: $g->defaultShift->nama_shift }}
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400">
                                    Belum Diplot
                                </span>
                            @endif
                        </td>
                        <td class="border-b border-gray-100 px-4 py-4 dark:border-gray-800 text-center">
                            @if($g->tgl_lahir)
                                <span class="text-gray-600 dark:text-gray-400 text-sm">
                                    {{ \Carbon\Carbon::parse($g->tgl_lahir)->format('d/m/Y') }}
                                </span>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="border-b border-gray-100 px-4 py-4 dark:border-gray-800 text-center">
                            @if($g->uid_rfid)
                                <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-600 dark:bg-brand-500/15 dark:text-brand-500">{{ $g->uid_rfid }}</span>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="border-b border-gray-100 px-4 py-4 dark:border-gray-800 text-center">
                            @if($g->id_finger)
                                <span class="inline-flex rounded-full bg-success-50 px-2.5 py-1 text-xs font-medium text-success-600 dark:bg-success-500/15 dark:text-success-500">{{ $g->id_finger }}</span>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        {{-- Kolom Bot WA — hanya tampil jika bot aktif --}}
                        @if($showBotCol)
                        <td class="border-b border-gray-100 px-4 py-4 dark:border-gray-800 text-center">
                            @if($g->no_wa)
                                <label class="inline-flex flex-col items-center cursor-pointer group">
                                    <input
                                        type="checkbox"
                                        class="sr-only guru-bot-toggle"
                                        data-id="{{ $g->id }}"
                                        data-nama="{{ $g->nama }}"
                                        data-url="{{ route('guru.toggle-bot-access', $g->id) }}"
                                        {{ $g->bot_access ? 'checked' : '' }}
                                    />
                                    <div class="bot-track relative w-10 h-5 rounded-full transition-colors duration-300 {{ $g->bot_access ? 'bg-brand-500' : 'bg-gray-300 dark:bg-gray-600' }}">
                                        <div class="bot-thumb absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-all duration-300" style="{{ $g->bot_access ? 'transform: translateX(20px);' : '' }}"></div>
                                    </div>
                                    <span class="text-xs mt-0.5 {{ $g->bot_access ? 'text-brand-500' : 'text-gray-400 dark:text-gray-500' }}">
                                        {{ $g->bot_access ? 'Ya' : 'Tidak' }}
                                    </span>
                                </label>
                            @else
                                <span class="text-xs text-gray-400 italic" title="Perlu nomor WA dulu">
                                    <i class="fas fa-phone-slash"></i>
                                </span>
                            @endif
                        </td>
                        @endif
                        <td class="border-b border-gray-100 px-4 py-4 dark:border-gray-800">
                            <div class="flex items-center justify-center gap-2" x-data="{}">
                                <!-- Enroll RFID -->
                                <button class="btnEnroll text-info-500 hover:text-info-700 hover:bg-info-50 p-2 rounded-lg transition" 
                                    data-id="{{ $g->id }}" data-nama="{{ $g->nama }}" data-uid="{{ $g->uid_rfid }}"
                                    @click="$dispatch('open-modal', 'modalEnrollRFID')" title="Registrasi RFID">
                                    <i class="fas fa-rss"></i>
                                </button>
                                
                                <!-- Enroll Fingerprint -->
                                <button class="btnFinger text-success-500 hover:text-success-700 hover:bg-success-50 p-2 rounded-lg transition" 
                                    data-id="{{ $g->id }}" data-nama="{{ $g->nama }}" data-finger="{{ $g->id_finger }}" data-school="{{ $g->school_id }}"
                                    @click="$dispatch('open-modal', 'modalEnrollFinger')" title="Registrasi Sidik Jari">
                                    <i class="fas fa-fingerprint"></i>
                                </button>
                                
                                <!-- Face ID Action (Delete/Reset) -->
                                @if($g->has_face_registered)
                                    <button type="button" class="btnDeleteFace text-purple-600 hover:text-purple-800 hover:bg-purple-50 dark:hover:bg-purple-900/20 p-2 rounded-lg transition" 
                                        data-id="{{ $g->id }}" data-nama="{{ $g->nama }}" title="Face ID Terdaftar (Klik untuk Hapus / Reset)">
                                        <i class="fas fa-smile-beam"></i>
                                    </button>
                                @else
                                    <span class="text-gray-300 dark:text-gray-600 p-2 inline-flex cursor-not-allowed" title="Face ID belum didaftarkan">
                                        <i class="fas fa-smile"></i>
                                    </span>
                                @endif
                                
                                <!-- Edit -->
                                <button class="btnEdit text-warning-500 hover:text-warning-700 hover:bg-warning-50 p-2 rounded-lg transition" 
                                    data-id="{{ $g->id }}" data-nama="{{ $g->nama }}" data-nip="{{ $g->nip }}" data-wa="{{ $g->no_wa }}" data-rfid="{{ $g->uid_rfid }}" data-shift="{{ $g->default_shift_id }}" data-is-global="{{ $g->is_global_report ? 1 : 0 }}" data-is-teacher="{{ $g->is_teacher_report ? 1 : 0 }}" data-tgl_lahir="{{ $g->tgl_lahir }}" data-telegram="{{ $g->telegram_chat_id }}" data-foto="{{ $g->foto ? $g->foto_url : '' }}"
                                    @click="$dispatch('open-modal', 'modalEditGuru')" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                
                                <!-- Delete -->
                                <button class="btnHapus text-error-500 hover:text-error-700 hover:bg-error-50 p-2 rounded-lg transition" 
                                    data-id="{{ $g->id }}" data-nama="{{ $g->nama }}"
                                    @click="$dispatch('open-modal', 'modalHapusGuru')" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $showBotCol ? 10 : 9 }}" class="border-b border-gray-100 px-4 py-8 dark:border-gray-800 text-center text-gray-500 dark:text-gray-400">
                            Tidak ada data {{ strtolower($labelKaryawan) }} ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <div class="px-5 py-4 border-t border-gray-200 dark:border-gray-800">
        {{ $guru->links('vendor.pagination.tailwind') }}
    </div>
</div>

<!-- ========================= MODALS ========================= -->

<!-- Modal Tambah -->
<x-ui.modal id="modalTambahGuru" :is-open="false" class="max-w-2xl">
    <div class="p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-xl font-bold text-gray-800 dark:text-white/90">Tambah {{ $labelKaryawan }}</h3>
            <button @click="open = false" class="text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('guru.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Foto {{ $labelKaryawan }} <span class="text-gray-400 font-normal">(opsional - otomatis dikompresi)</span></label>
                    <div class="flex items-center gap-3">
                        <div id="previewTambahWrapper" class="hidden w-14 h-18 aspect-[3/4] rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 shrink-0 bg-gray-50 dark:bg-gray-800 shadow-xs">
                            <img id="previewTambahImg" src="" class="w-full h-full object-cover object-top">
                        </div>
                        <div class="flex-1">
                            <input type="file" name="foto" id="inputFotoTambah" accept="image/*" onchange="handlePhotoUploadCompress(this, 'previewTambahImg', 'previewTambahWrapper')" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-600 hover:file:bg-brand-100 dark:file:bg-brand-900/30 dark:file:text-brand-400 cursor-pointer">
                            <span class="text-[11px] text-gray-400 block mt-1"><i class="fas fa-magic text-brand-500 mr-1"></i>Foto akan dikompresi otomatis agar ukuran ringan & seragam</span>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Lengkap <span class="text-error-500">*</span></label>
                    <input type="text" name="nama" required class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $labelNIP }}</label>
                    <input type="text" name="nip" placeholder="{{ $school && $school->isOffice() ? 'ID Pegawai (opsional)' : 'NIP' }}" class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal Lahir <span class="text-gray-400 font-normal">(opsional)</span></label>
                    <input type="date" name="tgl_lahir" class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">No WhatsApp <span class="text-error-500">*</span></label>
                    <input type="text" name="no_wa" placeholder="08xxx, 628xxx, atau kode negara LN (misal: 886xxx)" pattern="^(\+?[0-9\s\-]{8,20})$" required class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    <p class="mt-1 text-xs text-gray-500">Format: 08xxx, 628xxx, atau kode LN misal 886xxx / +886xxx (8-16 digit)</p>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Telegram Chat ID <span class="text-xs text-brand-500 font-normal">(via Bot Telegram)</span></label>
                    <input type="text" disabled placeholder="Terdaftar otomatis via Bot" class="w-full rounded-lg border border-gray-200 bg-gray-100 dark:bg-gray-800 text-gray-400 dark:text-gray-500 cursor-not-allowed px-4 py-2 outline-none dark:border-gray-700">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Default Shift Kerja <span class="text-gray-400 font-normal">(opsional)</span></label>
                    <select name="default_shift_id" class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                        <option value="">-- Pilih Shift (Opsional) --</option>
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}">{{ $s->nama_shift }} ({{ $s->formatted_jam_masuk }} - {{ $s->formatted_jam_pulang }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">UID RFID <span class="text-gray-400 font-normal">(opsional / Scan USB Reader)</span></label>
                    <input type="text" name="uid_rfid" placeholder="Tempel kartu ke USB Reader atau ketik UID..." class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 font-mono uppercase dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                </div>
                <div class="sm:col-span-2 space-y-2">
                    <label class="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300 cursor-pointer">
                        <input type="checkbox" name="is_global_report" value="1" class="rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900">
                        Terima Laporan Global (Rekap Harian Semua Siswa)
                    </label>
                    <label class="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300 cursor-pointer">
                        <input type="checkbox" name="is_teacher_report" value="1" class="rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900">
                        Laporan Guru (Rekap Harian Kehadiran Guru & Karyawan)
                    </label>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                <button type="button" @click="open = false" class="rounded-lg border border-gray-200 px-4 py-2 text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-800">Batal</button>
                <button type="submit" class="rounded-lg bg-brand-500 px-4 py-2 text-white hover:bg-brand-600">Simpan</button>
            </div>
        </form>
    </div>
</x-ui.modal>

<!-- Modal Edit -->
<x-ui.modal id="modalEditGuru" :is-open="false" class="max-w-2xl">
    <div class="p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-xl font-bold text-gray-800 dark:text-white/90">Edit {{ $labelKaryawan }}</h3>
            <button @click="open = false" class="text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form action="#" method="POST" id="formEditGuru" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Ganti Foto {{ $labelKaryawan }} <span class="text-gray-400 font-normal">(opsional - biarkan kosong jika tidak ingin mengubah)</span></label>
                        <button type="button" id="btnHapusFotoGuru" class="hidden text-xs text-red-600 hover:text-red-700 dark:text-red-400 font-medium items-center gap-1.5 px-2.5 py-1 rounded-lg border border-red-200 dark:border-red-900/50 bg-red-50 dark:bg-red-900/20 hover:bg-red-100 dark:hover:bg-red-900/40 transition cursor-pointer">
                            <i class="fas fa-trash-alt text-[10px]"></i> Hapus Foto Saat Ini
                        </button>
                    </div>
                    <div class="flex items-center gap-3">
                        <div id="previewEditWrapper" class="hidden w-14 h-18 aspect-[3/4] rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 shrink-0 bg-gray-50 dark:bg-gray-800 shadow-xs">
                            <img id="previewEditImg" src="" class="w-full h-full object-cover object-top">
                        </div>
                        <div class="flex-1">
                            <input type="file" name="foto" id="inputFotoEdit" accept="image/*" onchange="handlePhotoUploadCompress(this, 'previewEditImg', 'previewEditWrapper')" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-600 hover:file:bg-brand-100 dark:file:bg-brand-900/30 dark:file:text-brand-400 cursor-pointer">
                            <input type="hidden" name="hapus_foto" id="edit_hapus_foto" value="0">
                            <span class="text-[11px] text-gray-400 block mt-1"><i class="fas fa-magic text-brand-500 mr-1"></i>Foto akan dikompresi otomatis agar ukuran ringan & seragam</span>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Lengkap <span class="text-error-500">*</span></label>
                    <input type="text" name="nama" id="edit_nama" required class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $labelNIP }}</label>
                    <input type="text" name="nip" id="edit_nip" placeholder="{{ $school && $school->isOffice() ? 'ID Pegawai (opsional)' : 'NIP' }}" class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal Lahir <span class="text-gray-400 font-normal">(opsional)</span></label>
                    <input type="date" name="tgl_lahir" id="edit_tgl_lahir" class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">No WhatsApp <span class="text-error-500">*</span></label>
                    <input type="text" name="no_wa" id="edit_wa" placeholder="08xxx, 628xxx, atau kode negara LN (misal: 886xxx)" pattern="^(\+?[0-9\s\-]{8,20})$" required class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    <p class="mt-1 text-xs text-gray-500">Format: 08xxx, 628xxx, atau kode LN misal 886xxx / +886xxx (8-16 digit)</p>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Default Shift Kerja <span class="text-gray-400 font-normal">(opsional)</span></label>
                    <select name="default_shift_id" id="edit_default_shift_id" class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                        <option value="">-- Pilih Shift (Opsional) --</option>
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}">{{ $s->nama_shift }} ({{ $s->formatted_jam_masuk }} - {{ $s->formatted_jam_pulang }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Telegram Chat ID <span class="text-xs text-brand-500 font-normal">(via Bot Telegram)</span></label>
                    <input type="text" id="edit_telegram" disabled placeholder="Belum terhubung ke Bot Telegram" class="w-full rounded-lg border border-gray-200 bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 cursor-not-allowed px-4 py-2 outline-none dark:border-gray-700">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">UID RFID <span class="text-gray-400 font-normal"></span></label>
                    <input type="text" name="uid_rfid" id="edit_rfid" placeholder="Tempel kartu ke USB Reader atau ketik UID..." class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 font-mono uppercase dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                </div>
                <div class="sm:col-span-2 space-y-2">
                    <label class="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300 cursor-pointer">
                        <input type="checkbox" name="is_global_report" id="edit_global_report" value="1" class="rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900">
                        Terima Laporan Global (Rekap Harian Semua Siswa)
                    </label>
                    <label class="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300 cursor-pointer">
                        <input type="checkbox" name="is_teacher_report" id="edit_teacher_report" value="1" class="rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900">
                        Laporan Guru (Rekap Harian Kehadiran Guru & Karyawan)
                    </label>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                <button type="button" @click="open = false" class="rounded-lg border border-gray-200 px-4 py-2 text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-800">Batal</button>
                <button type="submit" class="rounded-lg bg-brand-500 px-4 py-2 text-white hover:bg-brand-600">Update</button>
            </div>
        </form>
    </div>
</x-ui.modal>

<!-- Modal Hapus -->
<x-ui.modal id="modalHapusGuru" :is-open="false" class="max-w-md">
    <div class="p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-xl font-bold text-error-500">Hapus {{ $labelKaryawan }}</h3>
            <button @click="open = false" class="text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form action="#" method="POST" id="formHapusGuru">
            @csrf
            @method('DELETE')
            <p class="text-gray-700 dark:text-gray-300 mb-6">Yakin ingin menghapus {{ strtolower($labelKaryawan) }}: <strong id="hapus_nama" class="text-gray-900 dark:text-white"></strong>?</p>
            <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                <button type="button" @click="open = false" class="rounded-lg border border-gray-200 px-4 py-2 text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-800">Batal</button>
                <button type="submit" class="rounded-lg bg-error-500 px-4 py-2 text-white hover:bg-error-600">Hapus</button>
            </div>
        </form>
    </div>
</x-ui.modal>

<!-- Modal Import -->
<x-ui.modal id="modalImportGuru" :is-open="false" class="max-w-xl">
    <style>
        .custom-scroll-box::-webkit-scrollbar { width: 6px; height: 6px; }
        .custom-scroll-box::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 4px; }
        .dark .custom-scroll-box::-webkit-scrollbar-track { background: #1e293b; }
        .custom-scroll-box::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        .custom-scroll-box::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        .dark .custom-scroll-box::-webkit-scrollbar-thumb { background: #475569; }
    </style>
    <div class="p-6" x-data="importFormGuru()">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-xl font-bold text-gray-800 dark:text-white/90">Import Data {{ $labelKaryawan }}</h3>
            <button @click="open = false; if(!isImporting) reset();" class="text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        
        <form @submit.prevent="submitForm" x-show="!isImporting && !isFinished" enctype="multipart/form-data">
            @csrf
            <div class="mb-4 rounded-lg bg-info-50 p-4 text-sm text-info-700 dark:bg-info-500/15 dark:text-info-500">
                <i class="fas fa-info-circle mr-1"></i> Gunakan file Excel (.xlsx) dengan format kolom: <strong>Nama, {{ $labelNIP }}, No WA</strong>.
            </div>
            <div class="space-y-4">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Pilih File Excel</label>
                    <input type="file" x-ref="fileInput" required accept=".xlsx,.xls,.csv" class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <a href="{{ route('guru.template') }}" class="text-sm font-medium text-brand-500 hover:underline"><i class="fas fa-download mr-1"></i> Download Template Excel</a>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                <button type="button" @click="open = false" class="rounded-lg border border-gray-200 px-4 py-2 text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-800">Batal</button>
                <button type="submit" class="rounded-lg bg-success-500 px-4 py-2 text-white hover:bg-success-600">Import Data</button>
            </div>
        </form>

        <!-- Progress Area -->
        <div x-show="isImporting" class="py-4" style="display: none;">
            <div class="mb-2 flex justify-between text-sm font-medium">
                <span class="text-gray-700 dark:text-gray-300">Sedang memproses...</span>
                <span class="text-brand-500" x-text="progress + '%'"></span>
            </div>
            <div class="h-2.5 w-full rounded-full bg-gray-200 dark:bg-gray-700">
                <div class="h-2.5 rounded-full bg-brand-500 transition-all duration-300 ease-out" :style="'width: ' + progress + '%'"></div>
            </div>
            <p class="mt-3 text-center text-xs text-gray-500 dark:text-gray-400">Mohon tunggu, memproses data bisa memakan waktu.</p>
        </div>

        <!-- Success/Partial/Error Result Area -->
        <div x-show="isFinished" class="py-2 text-center" style="display: none;">
            <!-- Icon State -->
            <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full"
                 :class="{
                    'bg-success-100 text-success-600 dark:bg-success-500/20 dark:text-success-400': status === 'success',
                    'bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400': status === 'partial',
                    'bg-error-100 text-error-600 dark:bg-error-500/20 dark:text-error-400': status === 'failed'
                 }">
                <i class="fas fa-2x"
                   :class="{
                    'fa-check': status === 'success',
                    'fa-exclamation-triangle': status === 'partial',
                    'fa-times': status === 'failed'
                   }"></i>
            </div>

            <!-- Title -->
            <h4 class="mb-1.5 text-lg font-bold text-gray-800 dark:text-white/90"
                x-text="status === 'success' ? 'Import Berhasil' : (status === 'partial' ? 'Import Selesai dengan Catatan' : 'Import Gagal')"></h4>

            <!-- Summary Message -->
            <p class="text-sm text-gray-600 dark:text-gray-300 mb-3" x-text="message"></p>

            <!-- Badges if there are counts -->
            <template x-if="countSuccess > 0 || countSkip > 0">
                <div class="flex items-center justify-center gap-2 mb-4 flex-wrap">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-success-50 text-success-700 border border-success-200 dark:bg-success-500/10 dark:text-success-400 dark:border-success-500/20">
                        <i class="fas fa-check-circle"></i> <span x-text="countSuccess"></span> Berhasil
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold"
                          :class="countSkip > 0 ? 'bg-error-50 text-error-700 border border-error-200 dark:bg-error-500/10 dark:text-error-400 dark:border-error-500/20' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'">
                        <i class="fas fa-times-circle"></i> <span x-text="countSkip"></span> Gagal / Dilewati
                    </span>
                </div>
            </template>

            <!-- Detailed Error Table Box -->
            <template x-if="failures && failures.length > 0">
                <div class="mt-4 text-left border border-error-200 dark:border-error-800/60 rounded-xl bg-error-50/40 dark:bg-error-950/20 p-3.5 mb-5 shadow-xs">
                    <div class="flex items-center justify-between mb-2.5">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-exclamation-circle text-error-500"></i>
                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200">
                                Rincian Penyebab Gagal (<span x-text="failures.length"></span> Baris):
                            </span>
                        </div>
                        <button type="button" @click="copyErrors" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-md border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 shadow-xs transition">
                            <i class="fas" :class="copied ? 'fa-check text-success-500' : 'fa-copy'"></i>
                            <span x-text="copied ? 'Tersalin!' : 'Salin Detail'"></span>
                        </button>
                    </div>

                    <!-- Scrollable List -->
                    <div class="custom-scroll-box rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900" style="max-height: 280px; overflow-y: auto; display: block;">
                        <table class="w-full text-left text-xs text-gray-600 dark:text-gray-300">
                            <thead class="bg-gray-100 dark:bg-gray-800 font-semibold text-gray-700 dark:text-gray-200 border-b border-gray-200 dark:border-gray-700" style="position: sticky; top: 0; z-index: 10;">
                                <tr>
                                    <th class="px-3 py-2 w-20">Baris</th>
                                    <th class="px-3 py-2 w-36">Nama / {{ $labelNIP }}</th>
                                    <th class="px-3 py-2">Penyebab Gagal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <template x-for="(item, i) in failures" :key="i">
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/40 transition">
                                        <td class="px-3 py-2 font-mono text-brand-600 dark:text-brand-400 font-medium whitespace-nowrap align-top">
                                            Baris <span x-text="item.row"></span>
                                        </td>
                                        <td class="px-3 py-2 align-top">
                                            <div class="font-medium text-gray-800 dark:text-gray-200" x-text="item.nama"></div>
                                            <div class="text-[11px] text-gray-500 dark:text-gray-400 font-mono" x-text="item.nip ? '{{ $labelNIP }}: ' + item.nip : ''"></div>
                                        </td>
                                        <td class="px-3 py-2 text-error-600 dark:text-error-400 font-medium align-top">
                                            <span x-text="item.reason"></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-2 text-[11px] text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                        <i class="fas fa-lightbulb text-amber-500"></i>
                        <span>Silakan koreksi data pada baris Excel di atas lalu upload kembali.</span>
                    </div>
                </div>
            </template>

            <!-- Buttons Action -->
            <div class="flex items-center justify-center gap-3">
                <template x-if="countSuccess > 0">
                    <button type="button" @click="location.reload()" class="rounded-lg bg-brand-500 px-5 py-2 text-sm font-medium text-white hover:bg-brand-600 transition shadow-xs">
                        <i class="fas fa-check mr-1.5"></i> Selesai & Muat Ulang
                    </button>
                </template>
                <button type="button" @click="reset()" class="rounded-lg border border-gray-300 dark:border-gray-700 px-5 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                    <i class="fas fa-redo mr-1.5"></i> <span x-text="countSuccess > 0 ? 'Upload File Lain' : 'Coba Lagi'"></span>
                </button>
            </div>
        </div>
    </div>
</x-ui.modal>

<!-- Modal Enroll RFID -->
<x-ui.modal id="modalEnrollRFID" :is-open="false" class="max-w-md">
    <div class="p-6 text-center">
        <div class="flex justify-end mb-2">
            <button @click="open = false" class="text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <div class="mb-4 inline-flex h-16 w-16 items-center justify-center rounded-full bg-brand-50 text-brand-500 dark:bg-brand-500/15">
            <i class="fas fa-id-card fa-2x"></i>
        </div>
        <h3 class="mb-2 text-2xl font-bold text-gray-800 dark:text-white/90">Registrasi RFID</h3>
        <h5 id="enroll_nama" class="font-medium text-gray-600 dark:text-gray-400 mb-6"></h5>

        <div id="uid_wrapper" class="hidden mb-4 rounded-lg bg-success-50 p-3 text-success-700 dark:bg-success-500/15 dark:text-success-500">
            UID Terdaftar: <strong id="enroll_uid" class="text-lg font-mono"></strong>
        </div>

        <div id="enroll_status" class="mb-4 min-h-10 flex items-center justify-center text-sm"></div>

        <!-- Scan via USB Reader / Input Manual -->
        <div class="mb-4 rounded-xl border border-gray-200 bg-gray-50/70 p-4 text-center dark:border-gray-700 dark:bg-gray-800/40">
            <div class="mb-2.5 flex items-center justify-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                <i class="fas fa-barcode text-brand-500"></i>
                <span>Scan USB Reader / Ketik Manual</span>
            </div>
            <div class="relative w-full" style="width: 100%;">
                <input type="text" id="inputManualUID" placeholder="Tap kartu / ketik UID..." style="width: 100%; text-align: center; padding-left: 20px; padding-right: 84px;" class="w-full text-center rounded-lg border border-gray-300 bg-white py-2.5 text-sm font-mono uppercase tracking-wider outline-none focus:border-brand-500 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                <button type="button" id="btnSimpanManualUID" style="position: absolute; right: 6px; top: 50%; transform: translateY(-50%); background-color: #4f6bed; color: #ffffff;" class="rounded-md px-3 py-1.5 text-xs font-medium text-white hover:opacity-90 transition shadow-xs inline-flex items-center gap-1">
                    <i class="fas fa-check text-[10px]"></i> Simpan
                </button>
            </div>
            <p class="mt-2 text-[11px] text-gray-400 dark:text-gray-500 text-center flex items-center justify-center gap-1">
                <i class="fas fa-info-circle text-[10px]"></i> Otomatis tersimpan saat kartu di-tap atau tekan Enter
            </p>
        </div>

        <div class="border-t border-gray-200 dark:border-gray-700 my-4"></div>

        <div class="flex flex-col gap-3">
            <button type="button" class="rounded-lg bg-brand-500 p-3 font-medium text-white hover:bg-brand-600 transition" id="btnMulaiEnroll">
                <i class="fas fa-rss mr-1"></i> Mulai Scan
            </button>
            <button type="button" class="rounded-lg bg-error-500 p-3 font-medium text-white hover:bg-error-600 transition disabled:opacity-50 disabled:cursor-not-allowed" id="btnHapusUID" disabled>
                <i class="fas fa-trash mr-1"></i> Hapus UID
            </button>
        </div>
    </div>
</x-ui.modal>

<!-- Modal Enroll Fingerprint -->
<x-ui.modal id="modalEnrollFinger" :is-open="false" class="max-w-md">
    <div class="p-6 text-center">
        <div class="flex justify-end mb-2">
            <button @click="open = false" class="text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <div class="mb-4 inline-flex h-16 w-16 items-center justify-center rounded-full bg-success-50 text-success-500 dark:bg-success-500/15">
            <i class="fas fa-fingerprint fa-2x"></i>
        </div>
        <h3 class="mb-2 text-2xl font-bold text-gray-800 dark:text-white/90">Registrasi Sidik Jari</h3>
        <h5 id="enroll_finger_nama" class="font-medium text-gray-600 dark:text-gray-400 mb-6"></h5>

        <div class="mb-4 text-left">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Pilih Device</label>
            <select id="finger_device_id" class="w-full rounded-lg border border-gray-200 bg-transparent px-4 py-2 outline-none focus:border-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                <option value="">-- Pilih Device --</option>
                @foreach($devices as $dev)
                    <option value="{{ $dev->id }}" data-school="{{ $dev->school_id }}">{{ $dev->name }} ({{ ucfirst($dev->type) }})</option>
                @endforeach
            </select>
        </div>

        <div id="finger_wrapper" class="hidden mb-4 rounded-lg bg-success-50 p-3 text-success-700 dark:bg-success-500/15 dark:text-success-500">
            ID Sidik Jari: <strong id="enroll_finger_id" class="text-lg"></strong>
        </div>

        <div id="enroll_finger_status" class="mb-6 min-h-10 flex items-center justify-center text-sm text-center"></div>

        <div class="flex flex-col gap-3">
            <button type="button" class="rounded-lg bg-success-500 p-3 font-medium text-white hover:bg-success-600 transition disabled:opacity-50 disabled:cursor-not-allowed" id="btnMulaiEnrollFinger">
                <i class="fas fa-fingerprint mr-1"></i> Mulai Scan Sidik Jari
            </button>
            <button type="button" class="rounded-lg bg-error-500 p-3 font-medium text-white hover:bg-error-600 transition disabled:opacity-50 disabled:cursor-not-allowed" id="btnHapusFinger" disabled>
                <i class="fas fa-trash mr-1"></i> Hapus Sidik Jari
            </button>
        </div>
    </div>
</x-ui.modal>

@endsection

@push('scripts')
    <!-- Minimal jQuery for legacy AJAX functionality, consider refactoring to Alpine/Fetch later -->
    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
    <script>
        $(document).ready(function () {
            let currentEditGuruId = null;
            let currentEditGuruNama = null;

            // Edit
            $('.btnEdit').on('click', function () {
                var id = $(this).data('id');
                var nama = $(this).data('nama');
                currentEditGuruId = id;
                currentEditGuruNama = nama;
                var nip = $(this).data('nip');
                var wa = $(this).data('wa');
                var telegram = $(this).data('telegram');
                var rfid = $(this).data('rfid');
                var isGlobal = $(this).data('is-global');
                var isTeacher = $(this).data('is-teacher');
                var tglLahir = $(this).data('tgl_lahir');
                var shift = $(this).data('shift');

                $('#edit_nama').val(nama);
                $('#edit_nip').val(nip);
                $('#edit_tgl_lahir').val(tglLahir);
                $('#edit_wa').val(wa);
                $('#edit_telegram').val(telegram);
                $('#edit_rfid').val(rfid);
                $('#edit_default_shift_id').val(shift || '');
                $('#edit_global_report').prop('checked', isGlobal == 1);
                $('#edit_teacher_report').prop('checked', isTeacher == 1);
                $('#edit_hapus_foto').val('0');

                var fotoUrl = $(this).data('foto');
                if (fotoUrl) {
                    $('#previewEditImg').attr('src', fotoUrl);
                    $('#previewEditWrapper').removeClass('hidden');
                    $('#btnHapusFotoGuru').removeClass('hidden').addClass('inline-flex');
                } else {
                    $('#previewEditImg').attr('src', '');
                    $('#previewEditWrapper').addClass('hidden');
                    $('#btnHapusFotoGuru').addClass('hidden').removeClass('inline-flex');
                }
                $('#inputFotoEdit').val('');

                $('#formEditGuru').attr('action', '{{ url('guru') }}/' + id);
            });

            // Hapus Foto Guru via AJAX
            $('#btnHapusFotoGuru').on('click', function () {
                if (!currentEditGuruId) return;

                if (!confirm('Hapus foto profil ' + (currentEditGuruNama || 'guru ini') + '?\n\nFoto akan dihapus secara permanen dari server.')) {
                    return;
                }

                var $btn = $(this);
                $btn.prop('disabled', true).addClass('opacity-50');

                $.post('{{ url('guru') }}/' + currentEditGuruId + '/delete-photo', {
                    _token: '{{ csrf_token() }}'
                }, function (res) {
                    if (res.ok || res.success) {
                        $('#previewEditImg').attr('src', '');
                        $('#previewEditWrapper').addClass('hidden');
                        $('#btnHapusFotoGuru').addClass('hidden').removeClass('inline-flex');
                        $('#inputFotoEdit').val('');
                        $('#edit_hapus_foto').val('1');

                        // Update attribute button di tabel
                        $('.btnEdit[data-id="' + currentEditGuruId + '"]').data('foto', '').attr('data-foto', '');

                        // Update avatar di tabel ke default initial avatar
                        var $rowImg = $('.btnEdit[data-id="' + currentEditGuruId + '"]').closest('tr').find('img').first();
                        if ($rowImg.length) {
                            $rowImg.attr('src', 'https://ui-avatars.com/api/?name=' + encodeURIComponent(currentEditGuruNama) + '&background=random&color=fff');
                        }

                        alert(res.message || 'Foto profil berhasil dihapus.');
                    } else {
                        alert('Gagal: ' + (res.message || 'Terjadi kesalahan saat menghapus foto'));
                    }
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menghubungi server.';
                    alert(msg);
                }).always(function () {
                    $btn.prop('disabled', false).removeClass('opacity-50');
                });
            });

            // Hapus
            $('.btnHapus').on('click', function () {
                var id = $(this).data('id');
                var nama = $(this).data('nama');
                $('#hapus_nama').text(nama);
                $('#formHapusGuru').attr('action', '{{ url('guru') }}/' + id);
            });

            // ==========================
            //  ENROLL LOGIC
            // ==========================
            let enrollGuruId = null;
            let enrollInterval = null;

            $('.btnEnroll').on('click', function () {
                enrollGuruId = $(this).data('id');
                $('#enroll_nama').text($(this).data('nama'));

                // Reset UI
                $('#enroll_status').html('');
                $('#uid_wrapper').addClass('hidden');
                $('#enroll_uid').text('');
                $('#btnHapusUID').prop('disabled', true);

                // Check existing UID
                var uid = $(this).data('uid');
                $('#inputManualUID').val('');
                if (uid) {
                    $('#enroll_uid').text(uid);
                    $('#uid_wrapper').removeClass('hidden');
                    $('#btnHapusUID').prop('disabled', false);
                }

                setTimeout(function () {
                    $('#inputManualUID').focus();
                }, 300);
            });

            // Simpan Manual UID / USB Scanner
            function simpanManualGuruUID() {
                if (!enrollGuruId) return;
                var uidVal = $('#inputManualUID').val().trim();
                if (!uidVal) {
                    alert('Silakan tempelkan kartu pada USB scanner atau ketikkan UID terlebih dahulu.');
                    $('#inputManualUID').focus();
                    return;
                }

                var $btn = $('#btnSimpanManualUID');
                $btn.prop('disabled', true).addClass('opacity-50');
                $('#enroll_status').html('<span class="text-brand-500"><i class="fas fa-spinner fa-spin mr-1"></i>Menyimpan UID...</span>');

                $.post('{{ url('guru') }}/' + enrollGuruId + '/save-uid', {
                    _token: '{{ csrf_token() }}',
                    uid: uidVal
                }, function (res) {
                    if (res.ok || res.success) {
                        $('#enroll_uid').text(res.uid);
                        $('#uid_wrapper').removeClass('hidden');
                        $('#btnHapusUID').prop('disabled', false);
                        $('#inputManualUID').val('');
                        $('#enroll_status').html('<span class="text-emerald-500 font-semibold"><i class="fas fa-check-circle mr-1"></i>' + (res.message || 'UID berhasil disimpan.') + '</span>');

                        // Update data di tabel & tombol
                        $('.btnEnroll[data-id="' + enrollGuruId + '"]').data('uid', res.uid).attr('data-uid', res.uid);
                        $('.btnEdit[data-id="' + enrollGuruId + '"]').data('rfid', res.uid).attr('data-rfid', res.uid);

                        var $row = $('.btnEnroll[data-id="' + enrollGuruId + '"]').closest('tr');
                        var $rfidBadge = $row.find('td:nth-child(4) span');
                        if ($rfidBadge.length) {
                            $rfidBadge.replaceWith('<span class="inline-flex rounded-full bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-600 dark:bg-brand-500/15 dark:text-brand-500">' + res.uid + '</span>');
                        }

                        setTimeout(function () { $('#inputManualUID').focus(); }, 300);
                    } else {
                        $('#enroll_status').html('<span class="text-error-500 font-semibold"><i class="fas fa-times-circle mr-1"></i>' + (res.message || 'Gagal menyimpan UID.') + '</span>');
                    }
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menyimpan UID.';
                    $('#enroll_status').html('<span class="text-error-500 font-semibold"><i class="fas fa-times-circle mr-1"></i>' + msg + '</span>');
                }).always(function () {
                    $btn.prop('disabled', false).removeClass('opacity-50');
                });
            }

            $('#btnSimpanManualUID').on('click', simpanManualGuruUID);
            $('#inputManualUID').on('keypress', function (e) {
                if (e.which === 13) {
                    e.preventDefault();
                    simpanManualGuruUID();
                }
            });

            $('#btnMulaiEnroll').on('click', function () {
                if (!enrollGuruId) return;

                $('#enroll_status').html('<span class="text-brand-500 animate-pulse"><i class="fas fa-spinner fa-spin mr-2"></i>Silakan tempelkan kartu RFID...</span>');

                // Request Enroll
                $.post('{{ url('guru') }}/' + enrollGuruId + '/enroll', {
                    _token: '{{ csrf_token() }}'
                }, function (res) {
                    if (res.ok) {
                        startEnrollPolling(enrollGuruId);
                    } else {
                        $('#enroll_status').html('<span class="text-error-500"><i class="fas fa-times-circle mr-1"></i>Gagal request enrollment.</span>');
                    }
                });
            });

            function startEnrollPolling(id) {
                if (enrollInterval) clearInterval(enrollInterval);
                let counter = 0;

                enrollInterval = setInterval(function () {
                    counter++;
                    if (counter > 20) { // 30 sec timeout
                        clearInterval(enrollInterval);
                        $('#enroll_status').html('<span class="text-warning-500"><i class="fas fa-exclamation-triangle mr-1"></i>Waktu habis. Coba lagi.</span>');
                        return;
                    }

                    $.get('{{ url('guru') }}/' + id + '/enroll-check', function (res) {
                        if (res.ok && res.uid) {
                            clearInterval(enrollInterval);
                            $('#enroll_uid').text(res.uid);
                            $('#uid_wrapper').removeClass('hidden');
                            $('#btnHapusUID').prop('disabled', false);
                            $('#enroll_status').html('<span class="text-success-500 font-bold"><i class="fas fa-check-circle mr-1"></i> Berhasil! Menyegarkan...</span>');

                            setTimeout(function () { location.reload(); }, 1500);
                        } else if (res.error) {
                            clearInterval(enrollInterval);
                            $('#enroll_status').html('<span class="text-error-500"><i class="fas fa-times-circle mr-1"></i>Gagal: ' + res.error + '</span>');
                        }
                    });
                }, 1500);
            }

            $('#btnHapusUID').on('click', function () {
                if (!enrollGuruId) return;
                if (!confirm('Hapus UID RFID guru ini?')) return;

                $.post('{{ url('guru') }}/' + enrollGuruId + '/delete-uid', {
                    _token: '{{ csrf_token() }}'
                }, function (res) {
                    if (res.ok) {
                        $('#uid_wrapper').addClass('hidden');
                        $('#enroll_uid').text('');
                        $('#btnHapusUID').prop('disabled', true);
                        $('#enroll_status').html('<span class="text-warning-500">UID dihapus.</span>');
                        setTimeout(function () { location.reload(); }, 1000);
                    }
                });
            });

            // Handle modal close to cancel enrollment
            window.addEventListener('close-modal', function(e) {
                if(e.detail === 'modalEnrollRFID') {
                    if (enrollInterval) clearInterval(enrollInterval);
                    if (enrollGuruId) {
                        $.post('{{ url('guru') }}/' + enrollGuruId + '/enroll-cancel', {
                            _token: '{{ csrf_token() }}'
                        });
                    }
                    enrollGuruId = null;
                }
                
                if(e.detail === 'modalEnrollFinger') {
                    if (enrollFingerInterval) clearInterval(enrollFingerInterval);
                    if (enrollFingerId) {
                        $.post('{{ url('guru') }}/' + enrollFingerId + '/enroll-finger-cancel', {
                            _token: '{{ csrf_token() }}'
                        });
                    }
                    enrollFingerId = null;
                }
            });

            // ==========================
            //  FINGERPRINT ENROLL LOGIC
            // ==========================
            let enrollFingerId = null;
            let enrollFingerInterval = null;
            const fingerDevices = @json($devices);

            $('.btnFinger').on('click', function () {
                enrollFingerId = $(this).data('id');
                var schoolId = $(this).data('school');
                $('#enroll_finger_nama').text($(this).data('nama'));

                // Reset UI
                $('#enroll_finger_status').html('');
                $('#finger_wrapper').addClass('hidden');
                $('#enroll_finger_id').text('');
                $('#btnHapusFinger').prop('disabled', true);

                // Populate and filter devices dropdown by school_id
                var $devSelect = $('#finger_device_id');
                $devSelect.empty().append('<option value="">-- Pilih Device --</option>');
                fingerDevices.forEach(function(dev) {
                    if (!schoolId || dev.school_id == schoolId) {
                        var typeLabel = dev.type ? dev.type.charAt(0).toUpperCase() + dev.type.slice(1) : '';
                        $devSelect.append($('<option>', {
                            value: dev.id,
                            text: dev.name + (typeLabel ? ' (' + typeLabel + ')' : '')
                        }));
                    }
                });
                $devSelect.val('');

                // Check existing Finger ID
                var fingerId = $(this).data('finger');
                if (fingerId) {
                    $('#enroll_finger_id').text(fingerId);
                    $('#finger_wrapper').removeClass('hidden');
                    $('#btnHapusFinger').prop('disabled', false);
                    $('#btnMulaiEnrollFinger').prop('disabled', true);
                    $('#enroll_finger_status').html('<span class="text-gray-500 dark:text-gray-400 text-xs"><i class="fas fa-info-circle mr-1"></i>Sidik jari sudah terdaftar. Hapus sidik jari terlebih dahulu jika ingin mendaftarkan ulang.</span>');
                } else {
                    $('#btnHapusFinger').prop('disabled', true);
                    $('#btnMulaiEnrollFinger').prop('disabled', false);
                }
            });

            $('#btnMulaiEnrollFinger').on('click', function () {
                if (!enrollFingerId) return;

                var deviceId = $('#finger_device_id').val();
                if (!deviceId) {
                    alert('Pilih device terlebih dahulu!');
                    return;
                }

                $('#enroll_finger_status').html('<span class="text-success-500 animate-pulse"><i class="fas fa-hand-point-up mr-2"></i>Tempelkan jari ke sensor...</span>');

                // Request Enroll with device_id
                $.post('{{ url('guru') }}/' + enrollFingerId + '/enroll-finger', {
                    _token: '{{ csrf_token() }}',
                    device_id: deviceId
                }, function (res) {
                    if (res.ok) {
                        startFingerEnrollPolling(enrollFingerId);
                    } else {
                        $('#enroll_finger_status').html('<span class="text-error-500"><i class="fas fa-times-circle mr-1"></i>Gagal request enrollment.</span>');
                    }
                });
            });

            function startFingerEnrollPolling(id) {
                if (enrollFingerInterval) clearInterval(enrollFingerInterval);
                let counter = 0;

                // Pesan bertahap sesuai fase enroll hardware:
                // Fase 1 (0-3 poll ~0-4.5 dtk): Tempel jari pertama
                // Fase 2 (4-6 poll ~6-9 dtk): Angkat jari
                // Fase 3 (7+ poll ~10.5+ dtk): Tempel jari kedua
                function updateStepMessage(c) {
                    if (c <= 3) {
                        $('#enroll_finger_status').html('<span class="text-success-500 animate-pulse"><i class="fas fa-hand-point-up mr-2"></i><b>Langkah 1/2:</b> Tempelkan jari ke sensor...</span>');
                    } else if (c <= 6) {
                        $('#enroll_finger_status').html('<span class="text-warning-500 animate-pulse"><i class="fas fa-arrow-up mr-2"></i><b>Langkah 1 selesai!</b> Sekarang <u>angkat jari</u>...</span>');
                    } else {
                        $('#enroll_finger_status').html('<span class="text-brand-500 animate-pulse"><i class="fas fa-hand-point-up mr-2"></i><b>Langkah 2/2:</b> Tempelkan jari <b>sekali lagi</b>...</span>');
                    }
                }

                enrollFingerInterval = setInterval(function () {
                    counter++;
                    if (counter > 40) { // 60 sec timeout
                        clearInterval(enrollFingerInterval);
                        $('#enroll_finger_status').html('<span class="text-warning-500"><i class="fas fa-exclamation-triangle mr-1"></i>Waktu habis. Coba lagi.</span>');
                        return;
                    }

                    // Update step guidance message
                    $.get('{{ url('guru') }}/' + id + '/enroll-finger-check', function (res) {
                        if (res.ok && res.id_finger && res.status === 'done') {
                            clearInterval(enrollFingerInterval);
                            $('#enroll_finger_id').text(res.id_finger);
                            $('#finger_wrapper').removeClass('hidden');
                            $('#btnHapusFinger').prop('disabled', false);
                            $('#enroll_finger_status').html('<span class="text-success-500 font-bold"><i class="fas fa-check-circle mr-1"></i> Berhasil! Menyegarkan...</span>');

                            setTimeout(function () { location.reload(); }, 1500);
                        } else if (res.status === 'failed') {
                            clearInterval(enrollFingerInterval);
                            $('#enroll_finger_status').html('<span class="text-error-500 font-bold"><i class="fas fa-times-circle mr-1"></i> ' + (res.message || 'Pendaftaran Gagal. Coba lagi.') + '</span>');
                        } else if (res.status === 'requested') {
                            // REAL-TIME HARDWARE STAGE
                            if (res.stage === 'lift_finger') {
                                $('#enroll_finger_status').html('<span class="text-warning-500 animate-pulse"><i class="fas fa-arrow-up mr-2"></i><b>Langkah 1 selesai!</b> Sekarang <u>angkat jari</u>...</span>');
                            } else if (res.stage === 'touch_2') {
                                $('#enroll_finger_status').html('<span class="text-brand-500 animate-pulse"><i class="fas fa-hand-point-up mr-2"></i><b>Langkah 2/2:</b> Tempelkan jari <b>sekali lagi</b>...</span>');
                            } else {
                                $('#enroll_finger_status').html('<span class="text-success-500 animate-pulse"><i class="fas fa-hand-point-up mr-2"></i><b>Langkah 1/2:</b> Tempelkan jari ke sensor...</span>');
                            }
                        }
                    });
                }, 1500);
            }

            $('#btnHapusFinger').on('click', function () {
                if (!enrollFingerId) return;
                if (!confirm('Hapus sidik jari guru ini dari semua device?')) return;

                $.post('{{ url('guru') }}/' + enrollFingerId + '/delete-finger', {
                    _token: '{{ csrf_token() }}'
                }, function (res) {
                    if (res.ok) {
                        $('#finger_wrapper').addClass('hidden');
                        $('#enroll_finger_id').text('');
                        $('#btnHapusFinger').prop('disabled', true);
                        $('#enroll_finger_status').html('<span class="text-warning-500">Sidik jari dihapus.</span>');
                        setTimeout(function () { location.reload(); }, 1000);
                    }
                });
            });

            // Delete Face ID handler for Guru
            $(document).on('click', '.btnDeleteFace', function () {
                var id = $(this).data('id');
                var nama = $(this).data('nama');
                if (!id) return;

                if (!confirm('Hapus/Reset data Face ID "' + nama + '"?\n\nSetelah dihapus, yang bersangkutan dapat mendaftarkan wajah baru melalui aplikasi mobile.')) {
                    return;
                }

                var $btn = $(this);
                $btn.prop('disabled', true).addClass('opacity-50');

                $.post('{{ url('guru') }}/' + id + '/delete-face', {
                    _token: '{{ csrf_token() }}'
                }, function (res) {
                    if (res.ok || res.success) {
                        alert('Face ID ' + nama + ' berhasil dihapus.');
                        location.reload();
                    } else {
                        alert('Gagal: ' + (res.message || 'Terjadi kesalahan'));
                        $btn.prop('disabled', false).removeClass('opacity-50');
                    }
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menghubungi server.';
                    alert(msg);
                    $btn.prop('disabled', false).removeClass('opacity-50');
                });
            });
        });

        // Automatic Client-Side Photo Compression & Preview
        function handlePhotoUploadCompress(input, imgId, wrapperId) {
            if (!input.files || !input.files[0]) return;
            const file = input.files[0];
            const imgEl = document.getElementById(imgId);
            const wrapperEl = document.getElementById(wrapperId);

            const reader = new FileReader();
            reader.onload = function(e) {
                if (imgEl && wrapperEl) {
                    imgEl.src = e.target.result;
                    wrapperEl.classList.remove('hidden');
                }

                // Compress on canvas to max 600px width / 800px height with 0.8 JPEG quality
                const img = new Image();
                img.onload = function() {
                    const canvas = document.createElement('canvas');
                    const maxW = 600;
                    const maxH = 800;
                    let w = img.width;
                    let h = img.height;

                    const ratio = Math.min(maxW / w, maxH / h, 1.0);
                    w = Math.round(w * ratio);
                    h = Math.round(h * ratio);

                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, w, h);

                    canvas.toBlob(function(blob) {
                        if (blob && window.DataTransfer) {
                            const dt = new DataTransfer();
                            const newFile = new File([blob], file.name.replace(/\.[^/.]+$/, "") + ".jpg", { type: "image/jpeg" });
                            dt.items.add(newFile);
                            input.files = dt.files;
                        }
                    }, 'image/jpeg', 0.8);
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        }

        // Alpine component for handling import progress
        function importFormGuru() {
            return {
                isImporting: false,
                isFinished: false,
                isSuccess: false,
                status: '',
                progress: 0,
                message: '',
                countSuccess: 0,
                countSkip: 0,
                failures: [],
                copied: false,
                interval: null,
                reset() {
                    this.isImporting = false;
                    this.isFinished = false;
                    this.isSuccess = false;
                    this.status = '';
                    this.progress = 0;
                    this.message = '';
                    this.countSuccess = 0;
                    this.countSkip = 0;
                    this.failures = [];
                    this.copied = false;
                    if(this.$refs.fileInput) this.$refs.fileInput.value = '';
                },
                copyErrors() {
                    if (!this.failures || !this.failures.length) return;
                    const text = "Rincian Gagal Import Data Guru:\n" + 
                        this.failures.map(f => `- Baris ${f.row}: ${f.nama} (NIP: ${f.nip || '-'}) => ${f.reason}`).join('\n');
                    navigator.clipboard.writeText(text).then(() => {
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2000);
                    });
                },
                submitForm() {
                    const fileInput = this.$refs.fileInput;
                    if (!fileInput.files.length) return;

                    this.isImporting = true;
                    this.isFinished = false;
                    this.progress = 0;

                    const formData = new FormData();
                    formData.append('fileExcel', fileInput.files[0]);
                    formData.append('_token', '{{ csrf_token() }}');

                    // Simulate progress for UI (goes up to 90%)
                    this.interval = setInterval(() => {
                        if (this.progress < 90) {
                            // Slow down as it gets higher
                            const increment = Math.max(1, Math.floor((90 - this.progress) / 10));
                            this.progress += increment;
                        }
                    }, 600);

                    fetch('{{ route('guru.import') }}', {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: formData
                    })
                    .then(response => {
                        if (!response.ok && response.status !== 422) throw new Error('Network response was not ok');
                        return response.json();
                    })
                    .then(data => {
                        clearInterval(this.interval);
                        this.progress = 100;
                        setTimeout(() => {
                            this.isImporting = false;
                            this.isFinished = true;
                            this.isSuccess = !!data.success;
                            this.status = data.status || (data.success ? 'success' : 'failed');
                            this.message = data.message || 'Proses import selesai.';
                            this.countSuccess = data.count_success || 0;
                            this.countSkip = data.count_skip || (data.errors ? data.errors.length : 0);
                            this.failures = data.errors || [];
                        }, 500);
                    })
                    .catch(error => {
                        clearInterval(this.interval);
                        this.progress = 100;
                        setTimeout(() => {
                            this.isImporting = false;
                            this.isFinished = true;
                            this.isSuccess = false;
                            this.status = 'failed';
                            this.message = 'Terjadi kesalahan sistem saat memproses file Excel.';
                            this.countSuccess = 0;
                            this.countSkip = 0;
                            this.failures = [];
                        }, 500);
                    });
                }
            }
        }
    </script>

    @if($showBotCol)
    {{-- Script AJAX toggle bot_access --}}
    <script>
    (function() {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        document.querySelectorAll('.guru-bot-toggle').forEach(function(checkbox) {
            checkbox.addEventListener('change', function() {
                const url    = this.getAttribute('data-url');
                const nama   = this.getAttribute('data-nama');
                const label  = this.closest('label');
                const track  = label.querySelector('.bot-track');
                const thumb  = track.querySelector('div');
                const badge  = label.querySelector('span');
                const cb     = this;

                cb.disabled = true;

                fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    }
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        const active = data.bot_access;

                        // Update toggle visual
                        if (active) {
                            track.classList.replace('bg-gray-300', 'bg-brand-500');
                            track.classList.replace('dark:bg-gray-600', 'bg-brand-500');
                            track.className = 'bot-track relative w-10 h-5 rounded-full transition-colors duration-300 bg-brand-500';
                            thumb.className = 'bot-thumb absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-all duration-300';
                            thumb.style.transform = 'translateX(20px)';
                            badge.textContent = 'Ya';
                            badge.className = 'text-xs mt-0.5 text-brand-500';
                        } else {
                            track.className = 'bot-track relative w-10 h-5 rounded-full transition-colors duration-300 bg-gray-300 dark:bg-gray-600';
                            thumb.className = 'bot-thumb absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-all duration-300';
                            thumb.style.transform = 'translateX(0)';
                            badge.textContent = 'Tidak';
                            badge.className = 'text-xs mt-0.5 text-gray-400 dark:text-gray-500';
                        }
                        
                        showBotToast(data.message, active ? 'success' : 'warning');
                    } else {
                        cb.checked = !cb.checked; // rollback
                        showBotToast(data.message || 'Gagal mengubah akses bot.', 'error');
                    }
                })
                .catch(() => {
                    cb.checked = !cb.checked;
                    showBotToast('Terjadi kesalahan jaringan.', 'error');
                })
                .finally(() => { cb.disabled = false; });
            });
        });

        function showBotToast(message, type) {
            const colors = { success: '#3C50E0', warning: '#F59E0B', error: '#EF4444' };
            const toast = document.createElement('div');
            toast.textContent = message;
            toast.style.cssText = `
                position:fixed;bottom:24px;right:24px;z-index:9999;
                background:${colors[type]};color:#fff;padding:12px 20px;
                border-radius:8px;font-size:13px;font-weight:500;
                box-shadow:0 4px 12px rgba(0,0,0,.18);opacity:0;
                transition:opacity .3s ease;max-width:380px;line-height:1.4;`;
            document.body.appendChild(toast);
            requestAnimationFrame(() => toast.style.opacity = '1');
            setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, 3500);
        }
    })();
    </script>
    @endif
@endpush