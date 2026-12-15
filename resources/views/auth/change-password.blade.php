@extends('layouts.app')

@section('title', 'Perbarui kata sandi | INFORUM')

@section('content')
    <section class="auth-shell auth-shell--stacked" aria-labelledby="password-heading">
        <div class="intro auth-intro">
            <div class="eyebrow">Keamanan akun</div>
            <h1 id="password-heading">Perbarui kata sandi.</h1>
            <p>Simpan kata sandi yang akan Anda gunakan untuk masuk ke INFORUM.</p>
        </div>

        <div class="card auth-card">
            <h2>Perbarui kata sandi</h2>
            <p class="card-description">Anda boleh tetap memakai kata sandi awal atau menggunakan NPM.</p>

            @if ($errors->any())
                <div class="notice" role="alert">Periksa kembali kata sandi dan konfirmasinya.</div>
            @endif

            <form method="POST" action="{{ route('password.change.update') }}">
                @csrf
                @method('PUT')
                <div class="field">
                    <label for="password">Kata sandi</label>
                    <div class="password-input-wrap">
                        <input id="password" name="password" type="password" autocomplete="new-password" required>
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

                <div class="field">
                    <label for="password_confirmation">Konfirmasi kata sandi baru</label>
                    <div class="password-input-wrap">
                        <input id="password_confirmation" name="password_confirmation" type="password"
                            autocomplete="new-password" required>
                        <button class="password-visibility-toggle" type="button" aria-label="Tampilkan konfirmasi kata sandi"
                            aria-controls="password_confirmation" aria-pressed="false" data-password-toggle>
                            <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" />
                                <circle cx="12" cy="12" r="2.5" />
                            </svg>
                            <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m3 3 18 18M10.6 6.2A10.7 10.7 0 0 1 12 6c6 0 9.5 6 9.5 6a16 16 0 0 1-3.1 3.6M6.2 6.2C3.8 7.7 2.5 12 2.5 12s3.5 6 9.5 6c1.2 0 2.2-.2 3.2-.6" />
                            </svg>
                        </button>
                    </div>
                </div>

                <button class="button auth-submit" type="submit">Simpan kata sandi</button>
            </form>
        </div>
    </section>
@endsection
