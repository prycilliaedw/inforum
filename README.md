# INFORUM

**Informatics Unified Resource and Management** adalah portal akademik Program Studi Informatika, Universitas Bengkulu.

## Fitur

- Halaman publik Beranda, Tentang, Akademik, dan Informasi.
- Login tanpa pendaftaran mandiri, pengelolaan sesi, dan dashboard sesuai peran.
- Modul operasional akademik, jadwal dan ruangan, ujian, antrean bimbingan, tinjauan supervisi, layanan mahasiswa, pengumuman, dan notifikasi.
- Empat role utama: `super_admin`, `admin`, `lecturer`, dan `student`; Kaprodi, Kepala Lab, Komti, dan Asdos dicatat sebagai penugasan tambahan.

## Teknologi

- PHP 8.3+
- Laravel 13
- MySQL 8.0.16+ dengan dukungan enforced `CHECK` constraints
- Blade dan CSS

## Menjalankan secara lokal

1. Pasang dependensi PHP dengan `composer install`.
2. Salin `.env.example` ke `.env`, lalu isi koneksi MySQL lokal.
3. Buat database `inforum`.
4. Jalankan `php artisan key:generate`.
5. Jalankan `php artisan migrate --seed` untuk membuat skema dan akun Super Admin awal.
6. Jalankan `php artisan db:seed --class=DemoAcademicDataSeeder` untuk mengisi data akademik sintetis dan akun contoh.
7. Jalankan `php artisan serve`.

Jangan unggah `.env`, dump database, log lokal, atau berkas kredensial ke repository. Data seeder hanya untuk pengembangan dan harus tetap sintetis; aplikasi ini tidak terhubung ke SIAKAD.
