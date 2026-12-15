<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="description" content="Informasi resmi Program Studi Informatika Universitas Bengkulu dan portal layanan akademik INFORUM.">
    <title>@yield('title', 'Program Studi Informatika') | INFORUM</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/inforum.css') }}?v={{ filemtime(public_path('css/inforum.css')) }}">
</head>
<body class="public-site">
    <header class="site-header">
        <div class="site-header-inner">
            <a class="site-brand" href="{{ route('home') }}" aria-label="INFORUM beranda">
                <img class="brand-logo" src="{{ asset('images/inforum-logo.png') }}" alt="">
                <span class="brand-copy">
                    <span class="brand-name">INFORUM</span>
                    <span class="brand-caption">Program Studi Informatika, Universitas Bengkulu</span>
                </span>
            </a>
            <nav class="site-nav" aria-label="Navigasi utama">
                <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
                <a href="{{ asset('tentang.html') }}">Tentang</a>
                <a href="{{ asset('akademik.html') }}">Akademik</a>
                <a href="{{ asset('informasi.html') }}">Informasi</a>
                <a class="site-nav-portal" href="{{ route('login') }}">Portal akademik</a>
            </nav>
            <details class="site-mobile-nav">
                <summary class="site-mobile-toggle" aria-label="Buka menu">
                    <span class="hamburger-lines" aria-hidden="true"><span></span><span></span><span></span></span>
                    <span class="visually-hidden">Menu</span>
                </summary>
                <button class="site-mobile-backdrop" type="button" aria-label="Tutup menu" onclick="this.closest('details').open = false"></button>
                <div class="site-mobile-panel">
                    <div class="site-mobile-heading">
                        <span>Pilih halaman</span>
                        <button class="site-mobile-close" type="button" onclick="this.closest('details').open = false">Tutup</button>
                    </div>
                    <nav class="site-mobile-links" aria-label="Navigasi utama">
                        <a href="{{ route('home') }}" onclick="this.closest('details').open = false" @if (request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
                        <a href="{{ asset('tentang.html') }}" onclick="this.closest('details').open = false">Tentang</a>
                        <a href="{{ asset('akademik.html') }}" onclick="this.closest('details').open = false">Akademik</a>
                        <a href="{{ asset('informasi.html') }}" onclick="this.closest('details').open = false">Informasi</a>
                        <a href="{{ route('login') }}" onclick="this.closest('details').open = false">Portal akademik</a>
                    </nav>
                </div>
            </details>
        </div>
    </header>

    @yield('content')

    <footer class="site-footer">
        <div class="site-footer-inner">
            <div class="footer-brand">
                <a class="site-brand" href="{{ route('home') }}">
                    <img class="brand-logo" src="{{ asset('images/inforum-logo.png') }}" alt="">
                    <span class="brand-copy">
                        <span class="brand-name">INFORUM</span>
                        <span class="brand-caption">Program Studi Informatika, Universitas Bengkulu</span>
                    </span>
                </a>
                <p>&copy; {{ date('Y') }} Program Studi Informatika, Universitas Bengkulu</p>
            </div>
            <nav class="footer-navigation" aria-label="Navigasi footer">
                <h2 class="footer-column-title">Navigasi</h2>
                <a href="{{ route('home') }}">Beranda</a>
                <a href="{{ asset('tentang.html') }}">Tentang</a>
                <a href="{{ asset('akademik.html') }}">Akademik</a>
                <a href="{{ asset('informasi.html') }}">Informasi</a>
                @foreach ($pages as $publicPage)
                    <a href="{{ route('public.pages.show', $publicPage->slug) }}">{{ $publicPage->title }}</a>
                @endforeach
                <a href="{{ route('login') }}">Portal akademik</a>
            </nav>
            <section class="footer-contact" aria-labelledby="footer-contact-title">
                <h2 class="footer-column-title" id="footer-contact-title">Kontak</h2>
                <dl class="footer-contact-list">
                    <div><dt>Instagram</dt><dd><a href="https://www.instagram.com/informatikaunib/">@informatikaunib</a></dd></div>
                    <div><dt>Email</dt><dd><a href="mailto:informatika@unib.ac.id">informatika@unib.ac.id</a></dd></div>
                    <div><dt>Telepon</dt><dd><a href="tel:+6281234567890">+62 812-3456-7890</a></dd></div>
                    <div><dt>Lokasi</dt><dd>Jl. W. R. Supratman, Kandang Limun, Kec. Muara Bangka Hulu, Kota Bengkulu, Bengkulu 38119</dd></div>
                </dl>
            </section>
        </div>
    </footer>
    <script>
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                document.querySelectorAll('.site-mobile-nav[open]').forEach((menu) => {
                    menu.open = false;
                });
            }
        });
    </script>
</body>
</html>
