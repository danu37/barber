# AGENTS.md — KuproyCut

NAMAPLIKASI INI ADALAH KuproyCut

## 1. Identitas Proyek

**NamaKuproyCut
**Jenis:** Sistem Informasi Antrean Barbershop Berbasis QR Code  
**Platform:** Web Responsive  
**Target:** Satu barbershop dengan satu tukang potong rambut.

### Tujuan
Membangun aplikasi untuk mempermudah pelanggan mengambil nomor antrean ketika datang langsung ke barbershop melalui QR Code.

Pelanggan tidak perlu menginstal aplikasi atau membuat akun. Cukup scan QR Code, mengisi formulir, dan mendapatkan nomor antrean otomatis.

---

## 2. Teknologi

Gunakan teknologi berikut:

- Backend: Laravel 12
- Frontend: Vue 3
- Adapter: Inertia.js
- Styling: Tailwind CSS
- Database: MySQL 8
- Authentication: Laravel Breeze
- QR Code: Simple QR Code
- Queue Monitoring: AJAX Polling setiap 5 detik
- Build Tool: Vite

Jangan menggunakan React, Next.js, atau microservices.

---

## 3. Aktor Sistem

### Pelanggan
Tidak memerlukan akun.

Fitur:
- Scan QR Code.
- Mengisi nama lengkap.
- Mengisi nomor WhatsApp.
- Mengisi alamat (opsional).
- Mendapatkan nomor antrean otomatis.
- Melihat posisi antrean.
- Memantau status antrean.
- Melihat riwayat kunjungan melalui akses privat.

### Admin
Harus login untuk mengakses dashboard.

Fitur:
- Dashboard statistik.
- Melihat antrean hari ini.
- Memanggil pelanggan.
- Memulai pelayanan.
- Menyelesaikan pelayanan.
- Melewati antrean.
- Membatalkan antrean.
- Melihat data pelanggan.
- Melihat riwayat kunjungan.
- Mengatur identitas barbershop.
- Mengelola QR Code.

---

## 4. Alur Utama Sistem

1. Pelanggan datang ke barbershop.
2. Pelanggan scan QR Code.
3. Sistem menampilkan formulir pendaftaran.
4. Pelanggan mengisi nama, WhatsApp, dan alamat opsional.
5. Sistem memvalidasi data.
6. Sistem membuat nomor antrean otomatis, misalnya A001.
7. Pelanggan diarahkan ke halaman pemantauan antrean.
8. Admin melihat antrean masuk.
9. Admin memanggil pelanggan.
10. Admin memulai pelayanan.
11. Setelah selesai, admin mengubah status menjadi completed.
12. Data kunjungan otomatis masuk ke riwayat.

Pendaftaran hanya diperbolehkan melalui QR Code khusus barbershop.

---

## 5. Database

Nama database: `db_barber`

Gunakan InnoDB, foreign key, index, dan migration Laravel.

### Tabel users
- id
- name
- email (unique)
- password
- timestamps

Digunakan untuk akun admin.

### Tabel customers
- id
- name
- whatsapp
- address (nullable)
- timestamps

Menyimpan identitas pelanggan.

### Tabel queues
- id
- customer_id (FK)
- queue_number
- queue_date
- status
- access_token (UUID, unique)
- called_at (nullable)
- started_at (nullable)
- completed_at (nullable)
- cancelled_at (nullable)
- called_by (FK users, nullable)
- completed_by (FK users, nullable)
- timestamps

Menyimpan transaksi antrean sekaligus riwayat kunjungan.

### Tabel queue_counters
- id
- queue_date (unique)
- last_number
- timestamps

Mengatur nomor antrean harian agar tidak duplikat.

### Tabel barbershop_settings
- id
- shop_name
- address
- phone
- opening_time
- closing_time
- qr_token (UUID)
- is_open
- timestamps

Menyimpan konfigurasi barbershop.

### Relasi
- Customer memiliki banyak Queue.
- Queue dimiliki satu Customer.
- Queue memiliki relasi called_by ke User.
- Queue memiliki relasi completed_by ke User.

Jangan membuat tabel tambahan tanpa alasan teknis yang jelas.

---

## 6. Status Antrean

Gunakan status berikut:

- waiting: Menunggu.
- called: Dipanggil.
- serving: Sedang dilayani.
- completed: Selesai.
- skipped: Dilewati.
- cancelled: Dibatalkan.

### Aturan transisi

- waiting → called
- called → serving
- serving → completed
- waiting/called → skipped
- waiting/called → cancelled

Antrean yang sudah selesai tidak boleh dipanggil atau dibatalkan kembali.

Hanya boleh ada satu antrean berstatus serving karena barbershop hanya memiliki satu tukang potong.

---

## 7. Aturan Bisnis

1. Nomor antrean dimulai dari A001 setiap hari.
2. Nomor antrean bertambah otomatis.
3. Nomor antrean tidak boleh duplikat pada tanggal yang sama.
4. Gunakan database transaction dan lockForUpdate() untuk pembuatan nomor antrean.
5. Satu pelanggan tidak boleh memiliki antrean aktif ganda pada hari yang sama.
6. Pelanggan tidak boleh mendaftar ketika barbershop tutup.
7. Pendaftaran harus melalui QR Code toko.
8. Pelanggan tidak perlu login.
9. Admin wajib login.
10. Hanya satu pelanggan yang boleh berstatus serving.
11. Riwayat kunjungan tidak boleh dihapus otomatis.
12. Semua perubahan status harus divalidasi di backend.
13. Nomor WhatsApp harus divalidasi.
14. Alamat pelanggan bersifat opsional.

Gunakan timezone `Asia/Jakarta`.

---

## 8. Halaman Aplikasi

### Halaman Pelanggan

- Form pendaftaran.
- Halaman berhasil mengambil antrean.
- Halaman nomor antrean.
- Halaman pemantauan antrean.
- Halaman riwayat pelanggan melalui token privat.

### Dashboard Admin

- Dashboard statistik.
- Manajemen antrean.
- Data pelanggan.
- Riwayat potong rambut.
- Pengaturan barbershop.
- Manajemen QR Code.
- Login dan logout.

### Dashboard Statistik

Tampilkan:
- Total antrean hari ini.
- Antrean menunggu.
- Sedang dilayani.
- Antrean selesai.
- Antrean dibatalkan.

---

## 9. Struktur Folder

Gunakan struktur modular Laravel.

### Backend

- Models
- Http/Controllers/Admin
- Http/Controllers/Customer
- Services
- Requests
- Policies

### Frontend

resources/js/Pages/
- Admin/Dashboard.vue
- Admin/Queues/
- Admin/Customers/
- Admin/History/
- Admin/Settings/
- Customer/Register.vue
- Customer/Tracking.vue

resources/js/Components/
- Layouts/
- UI Components/

Gunakan QueueService untuk seluruh logika bisnis antrean agar controller tidak terlalu banyak memuat logika.

---

## 10. Keamanan

- Password admin wajib menggunakan hashing Laravel.
- Gunakan middleware auth untuk semua halaman admin.
- Gunakan CSRF protection.
- Validasi seluruh input menggunakan Form Request.
- Gunakan UUID untuk access token pelanggan.
- Jangan menampilkan nomor WhatsApp atau alamat pelanggan secara publik.
- Terapkan rate limiting pada pendaftaran antrean.
- Jangan mempercayai validasi dari frontend saja.
- Hindari IDOR pada halaman pelanggan.
- Lindungi endpoint perubahan status antrean.
- Jangan menyimpan password atau token rahasia dalam repository.

QR Code bersifat khusus untuk lokasi barbershop, tetapi jangan menganggap QR statis sebagai bukti lokasi fisik pelanggan.

---

## 11. UI/UX Design

Gunakan desain modern, minimalis, profesional, dan nyaman dilihat.



untuk desain nya mirip seperti yang aku tambahkan file gambar yaitu di BarberQueue.png

### Tema
- Warna utama: Deep Forest Green.
- Warna pendukung: Emerald Green.
- Background: Off-white.
- Teks: Dark Slate.
- Gunakan tipografi modern dan mudah dibaca.

### Prinsip desain
- Responsive untuk desktop, tablet, dan smartphone.
- Dashboard tidak terlalu banyak menggunakan card.
- Navigasi sederhana.
- Tabel mudah dibaca.
- Tombol aksi memiliki label yang jelas.
- Gunakan loading state dan empty state.
- Gunakan dialog konfirmasi untuk tindakan penting.
- Berikan feedback sukses dan gagal.
- Halaman pelanggan harus sederhana dan mudah digunakan.

Jangan membuat desain terlalu gelap, terlalu ramai, atau berlebihan dengan animasi.

---

## 12. Arsitektur dan Standar Coding

- Gunakan MVC Laravel.
- Gunakan Service Layer untuk logika antrean.
- Gunakan Eloquent ORM.
- Gunakan database migration dan seeder.
- Gunakan Form Request untuk validasi.
- Gunakan route name yang konsisten.
- Gunakan transaksi database untuk operasi penting.
- Pisahkan logika backend dan tampilan frontend.
- Hindari duplikasi kode.
- Gunakan komponen Vue yang reusable.
- Jangan menambahkan package tanpa kebutuhan jelas.

---

## 13. Testing

Buat pengujian untuk:

1. Login admin.
2. Pendaftaran pelanggan.
3. Validasi formulir.
4. Generate nomor antrean.
5. Pencegahan nomor duplikat.
6. Pencegahan pendaftaran ganda.
7. Pembatasan satu pelayanan aktif.
8. Perubahan status antrean.
9. Pembatalan antrean.
10. Riwayat kunjungan.
11. Keamanan access token.
12. Pembatasan akses dashboard admin.

Gunakan PHPUnit atau Pest sesuai konfigurasi proyek.

---

## 14. Tahapan Pengembangan

### Tahap 1 — Setup
- Inisialisasi Laravel.
- Setup Vue dan Inertia.
- Setup Tailwind CSS.
- Setup database.
- Autentikasi admin.

### Tahap 2 — Database
- Membuat migration.
- Membuat model.
- Membuat relasi.
- Membuat seeder.

### Tahap 3 — Sistem Pelanggan
- QR Code.
- Form pendaftaran.
- Nomor antrean otomatis.
- Halaman pemantauan.

### Tahap 4 — Dashboard Admin
- Statistik.
- Manajemen antrean.
- Kontrol status antrean.
- Data pelanggan.

### Tahap 5 — Riwayat dan Pengaturan
- Riwayat kunjungan.
- Pengaturan barbershop.
- Manajemen QR Code.

### Tahap 6 — Testing
- Testing fungsional.
- Testing keamanan.
- Testing responsif.
- Perbaikan bug.

---

## 15. Instruksi Khusus untuk AI Developer

Sebelum melakukan coding:

1. Periksa struktur proyek yang sudah ada.
2. Periksa versi Laravel dan package yang digunakan.
3. Jangan menghapus file atau database yang sudah ada tanpa persetujuan.
4. Buat rencana implementasi berdasarkan tahapan.
5. Implementasikan satu tahap sampai selesai sebelum berpindah.
6. Pastikan setiap fitur benar-benar berfungsi, bukan hanya tampilan.
7. Jalankan migration dan testing setelah implementasi.
8. Periksa error backend dan frontend.
9. Jangan membuat data dummy sebagai pengganti fungsi backend.
10. Dokumentasikan perubahan penting.

**Target akhir:** menghasilkan aplikasi KuproyCut yang siap digunakan untuk mengelola antrean satu barbershop dengan satu tukang potong melalui sistem QR Code.