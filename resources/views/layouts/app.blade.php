<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'INFORUM')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/inforum.css') }}?v={{ filemtime(public_path('css/inforum.css')) }}">
</head>
<body class="public-site auth-site">
    <header class="site-header">
        <div class="site-header-inner">
            <a class="site-brand" href="{{ route('home') }}" aria-label="INFORUM beranda">
                <img class="brand-logo" src="{{ asset('images/inforum-logo.png') }}" alt="">
                <span class="brand-copy">
                    <span class="brand-name">INFORUM</span>
                    <span class="brand-caption">Program Studi Informatika, Universitas Bengkulu</span>
                </span>
            </a>
            <nav class="site-nav site-nav--small" aria-label="Navigasi utama">
                <a class="site-nav-portal" href="{{ route('home') }}">Kembali ke beranda</a>
            </nav>
        </div>
    </header>
    <main class="auth-main">
        @yield('content')
    </main>
    <script>
        document.addEventListener('click', function (event) {
            const toggle = event.target.closest('[data-password-toggle]');
            if (!toggle) return;

            const input = document.getElementById(toggle.getAttribute('aria-controls'));
            if (!input) return;

            const showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(showPassword));
            toggle.setAttribute('aria-label', showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    </script>
</body>
</html>
