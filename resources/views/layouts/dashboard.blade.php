<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $pageTitle }} | INFORUM</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/inforum.css') }}?v={{ filemtime(public_path('css/inforum.css')) }}">
</head>
<body class="public-site dashboard-site">
    <div class="application-shell">
        <header class="application-header">
            <div class="application-header-main">
                @include('components.dashboard.sidebar')
                <a class="site-brand" href="{{ route($dashboardRoute) }}" aria-label="INFORUM dashboard">
                    <img class="brand-logo" src="{{ asset('images/inforum-logo.png') }}" alt="">
                    <span class="brand-copy">
                        <span class="brand-name">INFORUM</span>
                        <span class="brand-caption">Program Studi Informatika, Universitas Bengkulu</span>
                    </span>
                </a>
                @include('components.dashboard.topbar')
            </div>
        </header>

        <main class="application-main">
            <header class="page-heading">
                <h1>{{ $pageTitle }}</h1>
            </header>
            @yield('content')
        </main>
    </div>
    <script>
        document.addEventListener('click', (event) => {
            const clickedMenu = event.target.closest('.account-menu');

            document.querySelectorAll('.account-menu[open]').forEach((menu) => {
                if (menu !== clickedMenu) {
                    menu.open = false;
                }
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                document.querySelectorAll('.account-menu[open]').forEach((menu) => {
                    menu.open = false;
                });
            }
        });
    </script>
</body>
</html>
