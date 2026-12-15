@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif

    <section class="toolbar">
        <p class="text-small">Jumlah akun: {{ $users->total() }}</p>
        <a class="button button--primary" href="{{ route('admin.users.create') }}">Tambah akun</a>
    </section>

    <x-dashboard.panel title="Daftar akun" description="Cari akun berdasarkan nama, lalu pilih peran atau status untuk menyaring daftar.">
        <form class="filter-row" method="GET" action="{{ route('admin.users.index') }}">
            <div class="field">
                <label for="q">Nama atau nama pengguna</label>
                <input id="q" name="q" value="{{ request('q') }}" maxlength="150" placeholder="Cari pengguna">
            </div>
            <div class="field">
                <label for="role">Peran</label>
                <select id="role" name="role">
                    <option value="">Semua peran</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->name }}" @selected(request('role') === $role->name)>{{ $role->display_label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <button class="button button--primary" type="submit">Terapkan filter</button>
            <a class="button" href="{{ route('admin.users.index') }}">Hapus filter</a>
        </form>

        @if ($users->isEmpty())
            <x-dashboard.empty-state title="Pengguna tidak ditemukan" message="Ubah kata kunci atau filter, atau buat akun baru." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr><th>Nama</th><th>NPM / NIDN / kode staf</th><th>Peran</th><th>Status</th><th>Tanggal dibuat</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $account)
                            <tr>
                                <td><span class="cell-primary">{{ $account->name }}</span></td>
                                <td>{{ $account->username }}</td>
                                <td>{{ $account->role?->display_label ?? '—' }}</td>
                                <td><x-dashboard.status-badge :status="$account->is_active ? 'active' : 'inactive'" /></td>
                                <td>{{ $account->created_at?->format('d/m/Y') ?? '—' }}</td>
                                <td>
                                    <div class="table-actions">
                                        <a class="button button--small" href="{{ route('admin.users.show', $account) }}">Lihat</a>
                                        @unless (auth()->user()->is($account))
                                        <a class="button button--small" href="{{ route('admin.users.edit', $account) }}">Ubah</a>
                                            <form method="POST" action="{{ route('admin.users.status', $account) }}"
                                                @if ($account->is_active) onsubmit="return confirm('Nonaktifkan akun ini?')" @endif>
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="is_active" value="{{ $account->is_active ? 0 : 1 }}">
                                                <button class="button button--small {{ $account->is_active ? 'button--danger' : '' }}" type="submit">
                                                    {{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">
                <span>Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }}</span>
                {{ $users->links() }}
            </div>
        @endif
    </x-dashboard.panel>
@endsection
