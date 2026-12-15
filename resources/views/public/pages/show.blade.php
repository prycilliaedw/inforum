@extends('layouts.public-site')

@section('title', $page->title)

@section('content')
    <div class="subpage-hero" aria-hidden="true"></div>
    <main class="page-main page-main--card">
        <div class="content-wrap">
            <a class="page-back-link" href="{{ route('home') }}">Kembali ke beranda</a>
            <h1 class="section-title">{{ $page->title }}</h1>
            <div class="page-content">{!! nl2br(e($page->content ?? '')) !!}</div>
            <p class="page-updated">Terakhir diperbarui {{ \Illuminate\Support\Carbon::parse($page->updated_at)->format('d/m/Y') }}</p>
        </div>
    </main>
@endsection
