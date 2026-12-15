# Arsitektur INFORUM

INFORUM menggunakan Laravel MVC. Route memilih middleware dan controller berdasarkan halaman serta role. Controller mengambil atau mengubah data, lalu mengirimkannya ke Blade view. `DashboardDataService` menyusun data untuk dashboard; `RoomAvailabilityService` memeriksa ketersediaan ruang.

```mermaid
flowchart LR
    browser[Browser]

    subgraph web[Web routes]
        publicRoutes[Halaman publik]
        authRoutes[Login dan sesi]
        roleRoutes[Route berdasarkan role]
    end

    browser --> publicRoutes
    browser --> authRoutes
    browser --> roleRoutes

    publicRoutes --> publicController[PublicSiteController]
    authRoutes --> authController[AuthenticatedSessionController]
    authRoutes --> passwordController[PasswordChangeController]
    roleRoutes --> middleware[Auth dan role middleware]
    middleware --> superAdmin[Controller Super Admin]
    middleware --> admin[Controller Administrasi Prodi]
    middleware --> lecturer[Controller Dosen]
    middleware --> student[Controller Mahasiswa]
    middleware --> notification[NotificationController]

    superAdmin --> dashboardData[DashboardDataService]
    admin --> dashboardData
    lecturer --> dashboardData
    student --> dashboardData
    admin --> roomAvailability[RoomAvailabilityService]

    publicController --> cms[(CMS pages)]
    superAdmin --> dataLayer[Query Builder dan Eloquent]
    admin --> dataLayer
    lecturer --> dataLayer
    student --> dataLayer
    notification --> dataLayer
    dashboardData --> dataLayer
    roomAvailability --> dataLayer
    dataLayer --> mysql[(MySQL: 53 tabel domain)]

    publicController --> publicViews[Blade publik]
    authController --> authViews[Blade autentikasi]
    passwordController --> authViews
    superAdmin --> roleViews[Blade dashboard dan modul]
    admin --> roleViews
    lecturer --> roleViews
    student --> roleViews
    notification --> roleViews
    publicViews --> assets[CSS dan gambar di public/]
    authViews --> assets
    roleViews --> assets

    tests[Feature tests] --> sqlite[(SQLite in-memory)]
```

## Role utama

| Role | Ruang kerja |
|---|---|
| `super_admin` | Akun, periode akademik, dan master data |
| `admin` | Operasional akademik, jadwal, ujian, tinjauan bimbingan, pengumuman, dan layanan |
| `lecturer` | Antrean dan catatan bimbingan |
| `student` | Antrean, ujian, pengumuman, layanan, dan riwayat bimbingan |

Kaprodi, Kepala Lab, Komti, dan Asdos adalah penugasan tambahan yang disimpan di `user_assignments`, bukan role utama.
