# PraktikumFlow

PraktikumFlow adalah aplikasi web berbasis PHP untuk mengelola ruangan laboratorium, jadwal praktikum, pemesanan ruangan, dan laporan kendala fasilitas.

## Tujuan dan pengguna

Aplikasi ini membantu laboratorium mengatur penggunaan ruangan serta mencegah jadwal pemesanan bertabrakan. Pengguna utamanya adalah:

- **Admin Laboratorium**, yang mengelola data dan meninjau pengajuan.
- **Ketua Asisten**, yang melihat jadwal, mengajukan pemesanan, dan melaporkan kendala.

Tidak tersedia pendaftaran akun publik.

## Teknologi

- PHP native
- MySQL atau MariaDB
- PDO untuk koneksi database
- HTML, CSS, dan JavaScript
- Tidak menggunakan framework atau paket eksternal

## Persyaratan sistem

- XAMPP dengan Apache dan MySQL/MariaDB
- PHP 8.1 atau lebih baru
- Ekstensi PHP PDO MySQL dan `mbstring`
- Browser web

## Instalasi menggunakan XAMPP

1. Buka PowerShell, lalu clone repository:

   ```powershell
   cd C:\xampp\htdocs
   git clone https://github.com/labsulll/praktikumflow.git
   cd praktikumflow
   ```

2. Jalankan **Apache** dan **MySQL** melalui XAMPP Control Panel.

3. Buka `http://localhost/phpmyadmin`. Pilih server MySQL, buka tab **Import**, pilih `database/praktikumflow.sql`, lalu jalankan impor. Gunakan akun MySQL yang memiliki izin membuat database.

   File SQL instalasi baru membuat database bernama `praktikumflow`, memilih database tersebut, membuat tabel, dan memasukkan data awal.

4. Dari folder proyek (`C:\xampp\htdocs\praktikumflow`), buat konfigurasi lokal dengan perintah:

   ```powershell
   Copy-Item config/database.example.php config/database.php
   ```

5. Buka dan edit `config/database.php`. Isi host, nama database, username, dan password sesuai konfigurasi MySQL lokal Anda. Nama database yang digunakan oleh skema adalah `praktikumflow`.

6. Buka aplikasi melalui `http://localhost/praktikumflow/`.

### Mengatur koneksi database

`config/database.example.php` adalah templat konfigurasi. Ganti placeholder di dalamnya dengan detail koneksi lokal Anda. File tersebut menggunakan PDO dengan charset `utf8mb4`. Jika koneksi gagal, detail kesalahan dicatat ke log server, sedangkan aplikasi menampilkan pesan umum dengan HTTP 503.

File `config/database.php` dibuat sendiri setelah proyek di-clone dan tidak tersedia di repository. File tersebut juga dikecualikan melalui `.gitignore`; jangan unggah konfigurasi lokal atau kredensial ke repository.

## Akun demo

Database instalasi baru menyediakan akun demo berikut:

- **Admin Laboratorium:** [admin@praktikumflow.local](mailto:admin@praktikumflow.local)
- **Ketua Asisten:** [ketua@praktikumflow.local](mailto:ketua@praktikumflow.local)

Kata sandi demo: **`PraktikumFlow2026`**. Kata sandi ini telah diverifikasi dengan `password_verify()` terhadap kedua hash akun pada `database/praktikumflow.sql`.

**Kredensial ini hanya untuk demonstrasi di localhost. Jangan gunakan pada layanan publik atau produksi.** Sebelum deployment publik, nonaktifkan atau ganti akun demo dan pastikan kredensial deployment tidak menggunakan nilai bawaan.

Kata sandi saat login maupun saat Admin membuat atau mengubah akun Ketua Asisten harus minimal 8 karakter, hanya berisi huruf dan angka, serta mengandung huruf kecil, huruf kapital, dan angka. Aturan ini diperiksa di browser dan server. Kata sandi lama yang tidak memenuhi aturan akan ditolak saat login; Admin dapat menggantinya melalui menu **Ketua Asisten**.

## Fitur aplikasi

### Admin Laboratorium

- Mengelola gedung, ruangan, fasilitas, akun Ketua Asisten, dan semester.
- Meninjau pemesanan serta menyetujui atau menolaknya.
- Melihat laporan kendala dan memperbarui statusnya.
- Memindahkan akun Ketua Asisten ke Tempat Sampah dan memulihkannya.
- Menghapus akun Ketua Asisten dari Tempat Sampah secara permanen.

Saat akun dipindahkan ke Tempat Sampah, data pemesanan dan laporan tetap tersimpan. Untuk penghapusan permanen melalui aplikasi, `includes/actions.php` menghapus laporan dan pemesanan terkait terlebih dahulu, kemudian menghapus akun dalam satu transaksi. Tabel `bookings` dan `complaints` memiliki foreign key ke `users` dengan aturan `ON DELETE RESTRICT`, sehingga akun tidak dapat dihapus langsung selama masih memiliki data terkait. Materi dan tanggal pertemuan ikut terhapus melalui aturan cascade dari pemesanan.

### Ketua Asisten

- Melihat jadwal penggunaan ruangan bersama.
- Mengajukan pemesanan ruangan dan melihat pemesanan milik akun sendiri.
- Mengirim laporan kendala dan melihat status laporan.
- Melihat profil akun.

Ruangan non-laboratorium dapat disimpan sebagai data, tetapi tidak ditampilkan sebagai pilihan pemesanan.

## Aturan pemesanan ruangan

- Pengajuan baru hanya dapat menggunakan semester yang aktif.
- Satu pengajuan dapat berisi **1–6 materi**. Setiap materi dapat dijadwalkan 1–10 kali, dengan total seluruh materi maksimal **10 pertemuan per pengajuan**.
- Tanggal pertemuan dihitung dari tanggal mulai dan akhir semester serta hari yang dipilih. Jadwal mencakup minggu ke-3 sampai ke-9 dan minggu ke-11 sampai ke-13; minggu ke-10 tidak dijadwalkan.
- Tanggal yang sudah lewat atau berada di luar rentang semester tidak dapat digunakan.
- Pemesanan **Menunggu** dan **Disetujui** sama-sama mengunci jadwal. Pemesanan **Ditolak** tidak lagi memblokir.
- Bentrok terjadi jika tanggal pertemuan sama pada semester dan ruangan yang sama, serta waktu pemesanan beririsan dengan pengajuan lain yang berstatus Menunggu atau Disetujui. Pemeriksaan dilakukan dalam transaksi untuk membantu mencegah pengajuan bersamaan melewati pemeriksaan konflik.

SQL instalasi awal menyediakan semester berikut:

- `2026/2027 Ganjil`: 1 Agustus 2026–31 Januari 2027, tidak aktif.
- `2026/2027 Genap`: mulai **1 Februari 2027** sampai 31 Juli 2027, aktif.

Jika tanggal pada semester aktif sudah lewat atau tidak cukup untuk jadwal yang diajukan, tambahkan semester berikutnya dengan tanggal akademik yang benar melalui menu **Data Semester**. Riwayat dan semester lama tetap tersimpan.

## Tabel dan relasi database

Database memiliki 10 tabel:

- `users`: akun Admin dan Ketua Asisten.
- `buildings`: data gedung.
- `rooms`: data ruangan; ruangan terhubung ke gedung melalui `building_id`.
- `facilities`: daftar fasilitas.
- `room_facilities`: penghubung many-to-many antara ruangan dan fasilitas. Primary key-nya gabungan `room_id` dan `facility_id`.
- `semesters`: rentang tanggal semester.
- `bookings`: pengajuan pemesanan; mengacu pada pengguna, ruangan, dan semester.
- `booking_materials`: materi dan jumlah pertemuan pada pemesanan.
- `booking_meetings`: tanggal pertemuan aktual; primary key-nya gabungan `booking_id` dan `meeting_number`.
- `complaints`: laporan kendala; mengacu pada pengguna pelapor dan ruangan.

Ringkasan foreign key:

- `rooms.building_id` → `buildings.id`
- `room_facilities.room_id` → `rooms.id`
- `room_facilities.facility_id` → `facilities.id`
- `bookings.user_id` → `users.id`
- `bookings.room_id` → `rooms.id`
- `bookings.semester_id` → `semesters.id`
- `booking_materials.booking_id` → `bookings.id`
- `booking_meetings.booking_id` → `bookings.id`
- `complaints.user_id` → `users.id`
- `complaints.room_id` → `rooms.id`

Skema juga mencakup batasan data, seperti tanggal akhir semester tidak boleh mendahului tanggal mulai, waktu akhir pemesanan harus setelah waktu mulai, dan jumlah pertemuan materi dibatasi 1–10. Relasi akun ke pemesanan dan laporan menggunakan `ON DELETE RESTRICT`; relasi materi dan tanggal pertemuan ke pemesanan menggunakan `ON DELETE CASCADE`.

## File migrasi

Lima file migrasi berikut ditujukan untuk database lama. File-file tersebut **bukan** pengganti `database/praktikumflow.sql` untuk instalasi baru.

- `database/migrasi_autentikasi.sql` — menyesuaikan role database lama yang masih memakai `assistant_lead` menjadi role yang digunakan aplikasi dan memastikan akun demo tersedia. Migrasi ini juga menetapkan kata sandi demo; periksa dampaknya pada akun sebelum menjalankannya.
- `database/migrasi_jurusan_pemesanan.sql` — menambahkan kolom jurusan pada pemesanan lama. Data lama yang tidak memiliki nilai jurusan akan kosong dan ditampilkan sebagai **Belum dicatat**.
- `database/migrasi_jadwal_pertemuan.sql` — membuat tabel materi dan tanggal pertemuan serta mengisi jadwal untuk pemesanan lama.
- `database/migrasi_jumlah_pertemuan_custom.sql` — menambahkan batas jumlah pertemuan materi 1–10. Jalankan setelah `migrasi_jadwal_pertemuan.sql`.
- `database/migrasi_data_ketua_asisten.sql` — menambahkan kolom NPM dan kelas pada akun Ketua Asisten. Data akun lama dapat dilengkapi melalui menu **Ketua Asisten**.

Sebelum menjalankan migrasi pada database lama, buat cadangan dan pastikan file migrasi sesuai dengan kondisi skema. Jalankan setiap migrasi paling banyak satu kali sesuai prasyaratnya.

## Bagian aplikasi

- `config/database.example.php`: templat konfigurasi koneksi PDO. `config/database.php` dibuat lokal setelah clone.
- `includes/bootstrap.php`: sesi, helper escape output, CSRF, dan pemeriksaan peran.
- `includes/actions.php`: pemrosesan formulir, autentikasi, validasi, serta operasi tulis melalui prepared statements.
- `includes/layout.php`: kerangka aplikasi, sidebar, navigasi, dan notifikasi.
- `pages/`: tampilan dasbor, data lab, akun Ketua Asisten, semester, pemesanan, laporan, profil, dan login.
- `assets/css/app.css` dan `assets/js/app.js`: tampilan responsif dan interaksi antarmuka.
- `database/praktikumflow.sql`: skema dan data awal untuk phpMyAdmin.

## Struktur folder repository

```text
praktikumflow/
├── assets/
│   ├── css/
│   │   └── app.css
│   ├── images/
│   │   └── lab-illustration.svg
│   └── js/
│       └── app.js
├── config/
│   ├── .htaccess
│   └── database.example.php
├── database/
│   ├── .htaccess
│   ├── migrasi_autentikasi.sql
│   ├── migrasi_data_ketua_asisten.sql
│   ├── migrasi_jadwal_pertemuan.sql
│   ├── migrasi_jumlah_pertemuan_custom.sql
│   ├── migrasi_jurusan_pemesanan.sql
│   └── praktikumflow.sql
├── includes/
│   ├── .htaccess
│   ├── actions.php
│   ├── bootstrap.php
│   └── layout.php
├── pages/
│   ├── .htaccess
│   ├── bookings.php
│   ├── complaints.php
│   ├── dashboard.php
│   ├── labs.php
│   ├── login.php
│   ├── profile.php
│   ├── semesters.php
│   └── users.php
├── .gitignore
├── .htaccess
├── index.php
└── README.md
```

`config/database.php` tidak ada di repository. Buat file tersebut secara lokal setelah clone dengan menyalin `config/database.example.php`.

## Keamanan dan keterbatasan

- Jangan mengunggah `config/database.php`, kredensial, atau konfigurasi lokal ke repository.
- File `.htaccess` membatasi akses web langsung ke beberapa folder melalui Apache. Aturan ini tidak menggantikan konfigurasi keamanan server dan tidak melindungi file yang sudah diunggah ke GitHub.
- Kata sandi demo hanya untuk localhost. Jangan menjalankan aplikasi di layanan publik dengan akun atau kredensial demo.
- Source code menggunakan autentikasi berbasis peran, pemeriksaan CSRF, escaping output, dan prepared statements. Ini bukan jaminan bahwa konfigurasi deployment publik sudah aman; tinjau dan amankan server sebelum penggunaan di luar lingkungan lokal.
- Tidak tersedia pendaftaran akun publik.
- Status laporan kendala berjalan melalui `reported`, `processing`, `handling`, dan `resolved`.

## Skenario uji manual

Lakukan pengujian pada database lokal khusus pengujian, bukan pada data produksi.

1. Masuk dengan akun demo dan pastikan akses halaman Admin ditolak untuk akun Ketua Asisten.
2. Uji pengelolaan gedung, ruangan, dan fasilitas. Pastikan ruangan non-laboratorium tidak muncul sebagai pilihan pemesanan.
3. Buat akun Ketua Asisten, lalu uji pemindahan ke Tempat Sampah, pemulihan akun, serta penghapusan permanen. Pastikan laporan dan pemesanan terkait terhapus saat penghapusan permanen.
4. Buat dan aktifkan semester. Pastikan hanya semester aktif yang tersedia saat membuat pemesanan.
5. Ajukan pemesanan sebagai Ketua Asisten, lalu setujui atau tolak sebagai Admin.
6. Coba mengajukan pemesanan dengan tanggal pertemuan, semester, dan ruangan yang sama serta waktu yang beririsan. Pengajuan harus ditolak jika jadwal yang bentrok berstatus Menunggu atau Disetujui; jadwal Ditolak tidak lagi memblokir.
7. Kirim laporan kendala, lalu uji perubahan statusnya sampai `resolved`.
8. Uji formulir dengan input wajib kosong, waktu tidak valid, serta penghapusan data yang masih direferensikan.
9. Periksa tampilan desktop dan ponsel, navigasi, serta dialog konfirmasi sebelum penghapusan.

## Repository

[https://github.com/labsulll/praktikumflow](https://github.com/labsulll/praktikumflow)
