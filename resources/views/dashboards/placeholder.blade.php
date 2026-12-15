@extends('layouts.app')

@section('title', 'Dashboard | INFORUM')

@section('content')
    <section class="placeholder-card">
        <div class="eyebrow">Ruang kerja {{ $roleLabel }}</div>
        <h1>Dashboard {{ $roleLabel }}</h1>
        <p>Autentikasi dan akses peran Anda sudah aktif. Fitur dashboard akan tersedia pada tahap pengembangan berikutnya.</p>

        <form class="logout-form" method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="button" type="submit">Keluar</button>
        </form>
    </section>
@endsection
