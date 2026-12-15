@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="dashboard-grid">
        <x-dashboard.panel title="Informasi akun" description="Identitas dan status akun pengguna.">
            <div class="detail-grid">
                <div class="detail-card"><small>Nama</small><strong>{{ $account->name }}</strong></div>
                <div class="detail-card"><small>NPM / NIDN / kode staf</small><strong>{{ $account->username }}</strong></div>
                <div class="detail-card"><small>Email</small><strong>{{ $account->email ?: 'Tidak diatur' }}</strong></div>
                <div class="detail-card"><small>Peran</small><strong>{{ $account->role?->display_label ?? '—' }}</strong></div>
                <div class="detail-card"><small>Status</small><strong>{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</strong></div>
                <div class="detail-card"><small>Harus mengganti kata sandi saat masuk</small><strong>{{ $account->must_change_password ? 'Ya' : 'Tidak' }}</strong></div>
                <div class="detail-card"><small>Dibuat</small><strong>{{ $account->created_at?->format('d/m/Y H:i') ?? '—' }}</strong></div>
                <div class="detail-card"><small>Terakhir masuk</small><strong>{{ $account->last_login_at?->format('d/m/Y H:i') ?? 'Belum pernah masuk' }}</strong></div>
            </div>
            <div class="form-actions">
                <a class="button" href="{{ route('admin.users.index') }}">Kembali ke daftar</a>
                @unless (auth()->user()->is($account))
                    <a class="button button--primary" href="{{ route('admin.users.edit', $account) }}">Edit akun</a>
                @endunless
            </div>
        </x-dashboard.panel>

        @unless (auth()->user()->is($account))
            <x-dashboard.panel title="Atur kata sandi awal" description="Masukkan tanggal lahir dengan format ddmmyyyy. Pengguna wajib menggantinya saat masuk berikutnya.">
                <form method="POST" action="{{ route('admin.users.password', $account) }}">
                    @csrf
                    @method('PATCH')
                    <div class="form-grid">
                        <div class="field">
                            <label for="password">Tanggal lahir (ddmmyyyy)</label>
                            <input id="password" type="password" name="password" minlength="8" maxlength="8" pattern="[0-9]{8}" inputmode="numeric" placeholder="ddmmyyyy" autocomplete="new-password" required>
                        </div>
                        <div class="field">
                            <label for="password_confirmation">Ulangi kata sandi</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" maxlength="8" pattern="[0-9]{8}" inputmode="numeric" placeholder="ddmmyyyy" autocomplete="new-password" required>
                        </div>
                    </div>
                    <div class="form-actions"><button class="button button--primary" type="submit">Reset kata sandi</button></div>
                </form>
            </x-dashboard.panel>
        @endunless
    </div>
@endsection
