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

    <div class="toolbar">
        <a class="button" href="{{ route('admin.master-data.catalogs') }}">Kembali ke data akademik</a>
        <a class="button button--primary" href="{{ route('admin.master-data.create', $catalog['slug']) }}">Tambah {{ strtolower($catalog['singular']) }}</a>
    </div>

    <x-dashboard.panel :title="$catalog['title']" description="Cari, tambah, ubah, atau hapus data yang belum digunakan.">
        <form class="filter-row" method="GET" action="{{ route('admin.master-data.index', $catalog['slug']) }}">
            <div class="field">
                <label for="q">Cari data</label>
                <input id="q" name="q" value="{{ request('q') }}" maxlength="150" placeholder="Kata kunci">
            </div>
            <button class="button button--primary" type="submit">Cari</button>
            <a class="button" href="{{ route('admin.master-data.index', $catalog['slug']) }}">Hapus pencarian</a>
        </form>

        @if ($records->isEmpty())
            <x-dashboard.empty-state title="Belum ada data" message="Pilih Tambah untuk memasukkan data pertama." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            @foreach ($catalog['columns'] as $label)
                                <th>{{ $label }}</th>
                            @endforeach
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($records as $record)
                            <tr>
                                @foreach ($catalog['columns'] as $column => $label)
                                    <td>
                                        @if (in_array($column, ['is_active'], true))
                                            <x-dashboard.status-badge :status="$record->{$column} ? 'active' : 'inactive'" />
                                        @else
                                            {{ $record->{$column} ?? '—' }}
                                        @endif
                                    </td>
                                @endforeach
                                <td>
                                    <div class="table-actions">
                                        <a class="button button--small" href="{{ route('admin.master-data.edit', [$catalog['slug'], $record->id]) }}">Ubah</a>
                                        <form method="POST" action="{{ route('admin.master-data.destroy', [$catalog['slug'], $record->id]) }}"
                                            onsubmit="return confirm('Hapus data ini? Data yang sudah digunakan tidak dapat dihapus.')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="button button--small button--danger" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">
                <span>Menampilkan {{ $records->firstItem() }}–{{ $records->lastItem() }} dari {{ $records->total() }}</span>
                {{ $records->links() }}
            </div>
        @endif
    </x-dashboard.panel>
@endsection
