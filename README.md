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
2. Salin `.env.example` ke `.env`, lalu isi koneksi MySQL lokal. Di PowerShell: `Copy-Item .env.example .env`.
3. Buat database `inforum`.
4. Jalankan `php artisan key:generate`.
5. Jalankan `php artisan migrate --seed` untuk membuat skema dan akun Super Admin awal.
6. Jalankan `php artisan db:seed --class=DemoAcademicDataSeeder` untuk mengisi data akademik sintetis dan akun contoh.
7. Jalankan `php artisan serve`.

Jalankan pemeriksaan dengan `php vendor/bin/phpunit --no-coverage`.

## Dokumen proyek

- [Dokumentasi resmi proyek](docs/Dokumentasi_Resmi_INFORUM_v1.0.md)
- [Diagram arsitektur](docs/ARCHITECTURE.md)
- [ERD 53 tabel domain](docs/ERD.md)
- [Catatan skema dan constraint](docs/SCHEMA_NOTES.md)
- [Hasil pengujian](docs/TEST_RESULTS.md)
- Skema database dibuat oleh migration di `database/migrations/`; data awal disiapkan oleh `database/seeders/`.

Jangan unggah `.env`, dump database, log lokal, atau berkas kredensial lokal ke repository. Data seeder hanya untuk pengembangan dan harus tetap sintetis; aplikasi ini tidak terhubung ke SIAKAD. Akun contoh meminta penggantian kata sandi saat login pertama.
