<div align="center">

# 🏫 Jagat Absen — Sistem Presensi & Manajemen Sekolah Cerdas

**Platform web terpadu untuk presensi otomatis, manajemen akademik KBM, kedisiplinan BK, ibadah, dan tabungan siswa digital dengan dukungan IoT (RFID & Fingerprint), AI Face Recognition, serta notifikasi real-time.**

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=for-the-badge&logo=alpinedotjs&logoColor=black)](https://alpinejs.dev)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![FastAPI](https://img.shields.io/badge/Face_AI-FastAPI_+_InsightFace-009688?style=for-the-badge&logo=fastapi&logoColor=white)](#1-presensi-multi-modal-iot--ai-face-recognition)
[![IoT](https://img.shields.io/badge/IoT-ESP8266_%2F_ESP32-E7352C?style=for-the-badge&logo=espressif&logoColor=white)](#1-presensi-multi-modal-iot--ai-face-recognition)

</div>

---

## 🌟 Tentang Aplikasi

**Jagat Absen** adalah solusi digital terpadu berbasis web untuk memodernisasi operasional harian sekolah, madrasah, pesantren, maupun instansi.

Tidak hanya mencatat kehadiran siswa dan guru, aplikasi ini menyatukan perangkat **IoT (RFID & Biometrik Sidik Jari)**, **AI Pengenalan Wajah (Face Recognition)**, **Layar Monitor Kiosk Lobi Real-Time**, pencatatan **Jurnal & Dokumentasi KBM**, **Absensi Sholat berbasis Hisab Kemenag RI**, **Catatan Pelanggaran & Konseling BK**, hingga **Loket Kasir Tabungan Siswa Digital berbasis RFID**.

Antarmuka web dirancang modern menggunakan **Tailwind CSS v4** dan **Alpine.js** dengan dukungan penuh **Dark/Light Mode**, tampilan responsif di desktop maupun ponsel, serta kustomisasi penuh identitas instansi (logo, favicon, kop surat laporan, hingga **PWA**).

---

## 🏗️ Arsitektur Ekosistem

```mermaid
flowchart LR
    subgraph Input["Perangkat & Kanal Akses"]
        IOT["Hardware IoT<br/>ESP8266/ESP32<br/>RFID & Fingerprint"]
        KIOSK["Web Kiosk Scanner<br/>Face ID & USB RFID"]
        WEB["Web Dashboard<br/>Multi-Role & Dark Mode"]
        MOB["Aplikasi Mobile & PWA<br/>Guru & Siswa"]
        CBT["Aplikasi Ujian / CBT<br/>Integrasi Sync API"]
    end

    subgraph Core["Jagat Absen Core (Laravel 12)"]
        API["REST API & Sanctum Auth"]
        ENGINE["Modul Presensi, KBM,<br/>BK & Tabungan Siswa"]
        SCHED["Otomasi & Queue Worker"]
    end

    subgraph Services["Layanan Pendukung"]
        AI["Face Engine AI<br/>Python FastAPI + InsightFace"]
        DB["MySQL 8.0"]
        CLOUD["Backup Otomatis<br/>Lokal & Cloudflare R2"]
        MSG["WhatsApp Gateway,<br/>Telegram Bot & FCM Push"]
    end

    IOT --> API
    KIOSK --> API
    WEB --> ENGINE
    MOB --> API
    CBT --> API

    API --> ENGINE
    ENGINE --> DB
    ENGINE --> AI
    ENGINE --> CLOUD
    ENGINE --> SCHED
    SCHED --> MSG
```

---

## ✨ Modul & Fitur Unggulan

### 1. Presensi Multi-Modal (IoT & AI Face Recognition)
- **RFID Card (ESP8266/ESP32 & USB Scanner):** Mendukung mode **1x scan** (masuk) maupun **2x scan** (masuk + pulang), penyimpanan antrean *offline* pada mesin scanner saat koneksi internet terputus (sinkronisasi otomatis saat kembali online), serta **Web RFID Simulator** untuk pengujian.
- **Biometrik Sidik Jari (AS608 & R307):** Pendaftaran (*enrollment*) sidik jari langsung dari dashboard web; dukungan sensor **R307** hingga 1.000 sidik jari dilengkapi *auto-backup* template ke server dan sinkronisasi antar mesin.
- **AI Face Recognition:** Pengenalan wajah cepat dan akurat berbasis **InsightFace (ArcFace)** dengan ekstraksi vektor 512-dimensi, *CLAHE Auto-Lighting* (tetap akurat di ruangan redup/backlight), dan pengenalan 1:N instan `< 0.5 ms`. Mendukung **Kiosk Scanner Face ID** di browser maupun absensi selfie *geofencing* di aplikasi mobile.
- **Kartu Gerbang (Gate Cards):** Otorisasi izin pulang lebih awal bagi siswa oleh guru piket atau satpam menggunakan kartu RFID maupun sidik jari khusus.

### 2. Monitoring Real-Time & Layar Kiosk Lobi
- **Live Presensi Siswa & Mode Fullscreen Kiosk:** Tampilan monitor khusus TV lobi/gerbang sekolah dengan pembaruan instan setiap 1 detik yang menampilkan foto & identitas siswa saat tap, lengkap dengan ringkasan statistik Hadir, Terlambat, dan Belum Tap.
- **Live Log Sistem & Request Inspector:** Pemantauan lalu lintas data perangkat scanner secara real-time untuk memastikan seluruh mesin berjalan optimal.

### 3. Akademik, Jurnal KBM, Ibadah & Kegiatan
- **Absensi Per Jam Pelajaran & Jurnal KBM:** Pencatatan kehadiran siswa per mata pelajaran, pengisian jurnal materi ajar (tersedia *Quick Jurnal* di dashboard guru), serta pengingat otomatis 5 menit sebelum jadwal mengajar dimulai.
- **Dokumentasi Foto/Video KBM:** Unggah bukti dokumentasi kegiatan belajar mengajar di kelas, lengkap dengan **Galeri Publik Dokumentasi KBM** per guru.
- **Absensi Sholat & Pengingat Waktu Sholat Otomatis:** Perhitungan jadwal sholat harian (Subuh, Dhuha, Dzuhur, Ashar, Maghrib, Isya) secara akurat menggunakan metode **Hisab Kemenag RI** sesuai koordinat lokasi sekolah, pencatatan presensi sholat, rekap Excel/PDF, dan pengingat otomatis ke grup WhatsApp kelas.
- **Absensi Kegiatan & Ekstrakurikuler:** Pengelolaan sesi kegiatan khusus atau ekstrakurikuler terjadwal beserta laporan kehadirannya.
- **Portal Pengajuan Izin & Sakit Mandiri:** Halaman publik bagi siswa atau orang tua untuk mengajukan izin/sakit secara online lengkap dengan lampiran surat/foto bukti, pelacakan status pengajuan, persetujuan (Approve/Reject) oleh sekolah, serta perpanjangan otomatis status sakit.
- **Manajemen Shift & Presensi Guru/Karyawan:** Pengaturan shift kerja, penjadwalan (*plotting*) shift secara massal, dan pemantauan kehadiran guru/staf harian.

### 4. Kedisiplinan Siswa & Konseling BK
- **Catatan Pelanggaran & Sistem Poin:** Pencatatan pelanggaran siswa dengan tingkat **Ringan, Sedang, dan Berat**, kategori pelanggaran yang dapat disesuaikan dengan tata tertib sekolah, serta akumulasi poin otomatis per siswa.
- **Riwayat Penanganan & Konseling BK:** Dokumentasi tindak lanjut pembinaan dan konseling (termasuk penerbitan SP 1–4 dan arsip berkas), histori kedisiplinan lengkap per siswa, serta ekspor laporan ke Excel dan PDF.

### 5. Keuangan & Buku Tabungan Siswa Digital
- **Layar Kasir POS Fullscreen (RFID):** Antarmuka loket transaksi setor dan tarik tabungan berkecepatan tinggi berbasis tap kartu RFID siswa khusus untuk Admin dan Bendahara.
- **Buku Tabungan Digital & Mutasi:** Pemantauan mutasi harian, rekapitulasi saldo per kelas dan siswa, notifikasi transaksi ke orang tua, akses buku tabungan digital bagi siswa, serta **Cetak Buku Tabungan (PDF)** dan ekspor Excel.

### 6. Notifikasi Multi-Kanal & Otomasi Cerdas
- **Integrasi WhatsApp Resmi Sekolah:** Terhubung langsung via scan QR Code atau Pairing Code untuk:
  - Notifikasi *check-in*, keterlambatan, dan *check-out* real-time ke siswa dan orang tua.
  - Laporan kehadiran harian & mingguan otomatis ke grup kelas, wali kelas, dan pimpinan sekolah.
  - Deteksi otomatis siswa **Alpha** dan **Bolos** beserta pemberitahuan langsung.
  - Broadcast pengumuman massal & terjadwal dengan pratinjau format WhatsApp (*bold*, _italic_, ~strike~).
  - Ucapan selamat ulang tahun otomatis untuk siswa dan guru.
- **Kustomisasi Template & Proteksi Anti-Blokir:** Editor template pesan fleksibel dengan dukungan variasi teks (**Spintax**), antrean pengiriman pintar (*adaptive delay*), *auto-retry*, dan *auto-reconnect*.
- **Telegram Bot & Push Notification (FCM):** Saluran notifikasi alternatif melalui Telegram Bot lengkap dengan riwayat pengiriman, serta *push notification* instan ke perangkat Android/iOS.

### 7. Pelaporan Profesional & Master Data
- **Rekapitulasi Interaktif:** Rekap Absensi Siswa, Kelas, Guru/Karyawan, Mata Pelajaran, Sholat, Kegiatan, Pelanggaran, dan Tabungan lengkap dengan filter periode serta pengurutan (*sorting* ASC/DESC) di setiap kolom.
- **Ekspor Excel (`.xlsx`) & Cetak PDF Resmi:** Dokumen PDF dilengkapi **kop surat sekolah**, logo instansi, dan blok tanda tangan kepala sekolah/NIP; ekspor Excel dengan tata letak profesional siap olah.
- **Master Data & Impor Massal:** Pengelolaan Jurusan, Kelas (dukungan hingga 2 wali kelas), Mata Pelajaran, Jam & Jadwal Pelajaran, Data Siswa (impor Excel & impor foto massal via ZIP), Data Guru, dan pembuatan akun pengguna secara massal.

### 8. Integrasi Ekosistem, Branding & Keamanan Data
- **Aplikasi Mobile & White-Label PWA:** Terintegrasi penuh dengan aplikasi Android/iOS untuk guru dan siswa serta dukungan **PWA** menggunakan nama, logo, dan ikon resmi sekolah.
- **Integrasi CBT / Aplikasi Ujian:** Sinkronisasi otomatis data siswa, guru, kelas, mata pelajaran, jadwal pelajaran, dan rekap absensi dengan sistem ujian berbasis komputer (CBT).
- **Kustomisasi Identitas Sekolah:** Pengaturan penuh logo, favicon, tema tampilan, kop surat cetak, dan jadwal operasional sekolah.
- **Backup & Restore Otomatis:** Pencadangan database berkala secara otomatis (lokal maupun cloud **Cloudflare R2**) serta fitur Backup & Restore mandiri dari dashboard admin.
- **Keamanan & Audit Log:** Perlindungan *anti-brute force* pada halaman login serta pencatatan lengkap log pengiriman WhatsApp, Telegram, dan aktivitas API.

---

## 👥 Hak Akses Berbasis Peran (Role-Based Access)

| Peran | Ruang Lingkup & Kemampuan Utama |
| :--- | :--- |
| **Administrator Sekolah** | Kontrol penuh data master, perangkat scanner & Kiosk (RFID / Fingerprint / Face ID), jadwal & shift, konfigurasi WhatsApp/Telegram, template pesan, broadcast, manajemen user, backup & restore, serta seluruh laporan. |
| **Waka Kurikulum** | Pengelolaan jadwal & mata pelajaran, pemantauan absensi & rekap siswa/guru, jurnal & dokumentasi KBM, kedisiplinan siswa, serta monitoring real-time. |
| **Wali Kelas** | Pemantauan presensi harian, rekap absensi siswa & kelas binaan, catatan pelanggaran/BK, serta pantauan saldo tabungan kelasnya. |
| **Guru Pengajar** | Dashboard guru dengan *Quick Jurnal*, absensi per jam pelajaran, dokumentasi KBM, catatan pelanggaran, serta monitoring tabungan siswa. |
| **Bendahara Tabungan** | Akses khusus Dashboard Bendahara, Layar Kasir POS Tabungan berbasis RFID, monitoring mutasi transaksi, dan rekap saldo siswa. |
| **Siswa** | Akses mandiri riwayat kehadiran pribadi, buku tabungan digital, pengajuan izin/sakit online, dan pembaruan profil. |

---

## 🛠️ Teknologi yang Digunakan

| Layer | Teknologi |
| :--- | :--- |
| **Backend & API** | Laravel 12 (PHP 8.2+), Laravel Sanctum, Task Scheduling & Queue |
| **Frontend & UI** | Blade, Tailwind CSS v4, Alpine.js, ApexCharts, FullCalendar, Vite 7 |
| **Database** | MySQL 8.0 |
| **AI Face Recognition** | Python FastAPI, InsightFace (ArcFace), ONNX Runtime, OpenCV, NumPy |
| **IoT & Biometrik** | ESP8266 / ESP32 (RFID RC522, Fingerprint AS608 & R307), USB RFID Reader |
| **Notifikasi & Messaging** | WhatsApp Gateway (GOWA), Telegram Bot API, Firebase Cloud Messaging (FCM HTTP v1) |
| **Backup & Penyimpanan** | Cloudflare R2 (S3-Compatible), Penyimpanan Lokal / Eksternal |
| **Laporan & Dokumen** | Laravel DomPDF, PhpSpreadsheet |

---

## 👨‍💻 Kontak & Pengembang

Dikembangkan oleh **Ahmad Daqiqi** ([@kangdaqiq](https://github.com/kangdaqiq)) — **Jagat Tech**

- 📧 Email: [kangdaqiq@gmail.com](mailto:kangdaqiq@gmail.com)
- 🐙 GitHub: [github.com/kangdaqiq](https://github.com/kangdaqiq)
