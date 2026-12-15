@extends('layouts.public-site')

@section('title', 'Beranda')

@section('content')
    <main>
        <section class="home-hero" aria-labelledby="home-title">
            <div class="home-hero-inner">
                <p class="hero-kicker">Portal Akademik Terpadu</p>
                <h1 id="home-title">Selamat datang di INFORUM.</h1>
                <p>Kelola akses dan aktivitas akademik Program Studi Informatika melalui satu ruang kerja yang aman.</p>
                <a class="button button--hero" href="{{ route('login') }}">Masuk ke portal akademik</a>
            </div>
        </section>

        @if ($pages->isNotEmpty())
            <section class="home-pages" id="informasi" aria-labelledby="information-title">
                <div class="home-section-heading">
                    <div>
                        <p class="section-kicker">Jelajahi INFORUM</p>
                        <h2 id="information-title">Informasi</h2>
                    </div>
                </div>
                <div class="page-card-grid">
                    @foreach ($pages as $page)
                        <a class="page-card" href="{{ route('public.pages.show', $page->slug) }}">
                            <span class="page-card-label">Program Studi Informatika</span>
                            <h3>{{ $page->title }}</h3>
                            @if (filled($page->content))
                                <p>{{ \Illuminate\Support\Str::limit(strip_tags($page->content), 150) }}</p>
                            @endif
                            <span class="page-card-link">Baca selengkapnya</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </main>
@endsection
