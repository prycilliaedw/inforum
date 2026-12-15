# Hasil Pengujian INFORUM

**Tanggal:** 16 Desember 2026  
**Status:** Lulus

## Suite fitur

```text
Command: php vendor/bin/phpunit --no-coverage
PHP: 8.5.9
Laravel: 13.46.0
PHPUnit: 11.5.58
Tests: 66
Assertions: 369
Result: OK
```

Pengujian mencakup autentikasi, pembatasan role, dashboard, operasional akademik, jadwal dan ruang, ujian, bimbingan, layanan, pengumuman, seeder, dan halaman publik.

Tes menggunakan SQLite `:memory:` dan menjalankan ulang migration untuk setiap tes. Migration `2026_12_15_999_add_integrity_check_constraints.php` dilewati oleh test harness karena constraint tersebut memakai sintaks MySQL. Constraint itu perlu diuji pada MySQL 8.0.16 atau lebih baru; status migration pada database pengembangan lokal sebelumnya menunjukkan seluruh migration telah dijalankan.
