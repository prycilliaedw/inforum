@extends('layouts.app')

@section('title', 'Masuk | INFORUM')

@section('content')
    <section class="auth-shell auth-shell--stacked" aria-labelledby="welcome-heading">
        <div class="intro auth-intro">
            <div class="eyebrow">Portal akademik terpadu</div>
            <h1 id="welcome-heading">Selamat datang di INFORUM.</h1>
            <p>Kelola akses dan aktivitas akademik Program Studi Informatika melalui satu ruang kerja yang aman.</p>
        </div>

        <div class="card auth-card">
            <h2>Masuk ke akun</h2>
            <p class="card-description">Masuk dengan NPM, NIDN, atau kode unik staf. Kata sandi awal memakai format tanggal lahir ddmmyyyy.</p>

            @if ($errors->any())
                <div class="notice" role="alert">Nama pengguna atau kata sandi tidak sesuai. Periksa kembali informasi akun Anda.</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="field">
                    <label for="username">NPM / NIDN / kode staf</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}"
                        autocomplete="username" maxlength="50" required autofocus>
                    @error('username')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">Kata sandi</label>
                    <div class="password-input-wrap">
                        <input id="password" name="password" type="password" autocomplete="current-password" required>
                        <button class="password-visibility-toggle" type="button" aria-label="Tampilkan kata sandi"
                            aria-controls="password" aria-pressed="false" data-password-toggle>
                            <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" />
                                <circle cx="12" cy="12" r="2.5" />
                            </svg>
                            <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m3 3 18 18M10.6 6.2A10.7 10.7 0 0 1 12 6c6 0 9.5 6 9.5 6a16 16 0 0 1-3.1 3.6M6.2 6.2C3.8 7.7 2.5 12 2.5 12s3.5 6 9.5 6c1.2 0 2.2-.2 3.2-.6" />
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <label class="remember">
                    <input name="remember" type="checkbox" value="1">
                    <span>Ingat saya di perangkat ini</span>
                </label>

                <button class="button auth-submit" type="submit">Masuk</button>
            </form>
        </div>
    </section>
@endsection
