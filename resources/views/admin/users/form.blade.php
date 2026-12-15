@extends('layouts.dashboard')

@section('content')
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <strong>Periksa kembali data yang dimasukkan.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-dashboard.panel :title="$editing ? 'Edit akun' : 'Buat akun baru'"
        description="Gunakan NPM untuk mahasiswa, NIDN untuk dosen, dan kode unik untuk staf. Pengguna wajib mengganti kata sandi setelah masuk pertama kali.">
        <form method="POST" action="{{ $editing ? route('admin.users.update', $account) : route('admin.users.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="form-grid">
                <div class="field">
                    <label for="name">Nama lengkap</label>
                    <input id="name" name="name" value="{{ old('name', $account->name) }}" maxlength="150" required>
                    @error('name')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="username">NPM / NIDN / kode staf</label>
                    <input id="username" name="username" value="{{ old('username', $account->username) }}" maxlength="50" autocomplete="off" required>
                    @error('username')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="email">Email (opsional)</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $account->email) }}" maxlength="255">
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="role_id">Peran</label>
                    <select id="role_id" name="role_id" required>
                        <option value="">Pilih peran</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected((string) old('role_id', $account->role_id) === (string) $role->id)>
                                {{ $role->display_label }}
                            </option>
                        @endforeach
                    </select>
                    @error('role_id')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="is_active">Status akun</label>
                    <select id="is_active" name="is_active" required>
                        <option value="1" @selected((string) old('is_active', $account->exists ? (int) $account->is_active : 1) === '1')>Aktif</option>
                        <option value="0" @selected((string) old('is_active', $account->exists ? (int) $account->is_active : 1) === '0')>Nonaktif</option>
                    </select>
                    @error('is_active')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                @unless ($editing)
                    <div class="field">
                        <label for="password">Kata sandi awal (tanggal lahir ddmmyyyy)</label>
                        <input id="password" type="password" name="password" minlength="8" maxlength="8" pattern="[0-9]{8}" inputmode="numeric" placeholder="ddmmyyyy" autocomplete="new-password" required>
                        @error('password')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="password_confirmation">Ulangi kata sandi awal</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" maxlength="8" pattern="[0-9]{8}" inputmode="numeric" placeholder="ddmmyyyy" autocomplete="new-password" required>
                    </div>
                @endunless
            </div>

            <div class="form-actions">
                <button class="button button--primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Tambah akun' }}</button>
                <a class="button" href="{{ $editing ? route('admin.users.show', $account) : route('admin.users.index') }}">Batal</a>
            </div>
        </form>
    </x-dashboard.panel>
@endsection
