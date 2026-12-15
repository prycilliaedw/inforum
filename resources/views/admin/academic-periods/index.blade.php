@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    <div class="toolbar">
        <p class="text-small">Semester lama tetap tersimpan sebagai riwayat.</p>
        <a class="button button--primary" href="{{ route('admin.academic-periods.create') }}">Tambah semester</a>
    </div>

    <x-dashboard.panel title="Daftar semester" description="Pilih satu semester untuk dijadikan semester aktif.">
        @if ($periods->isEmpty())
            <x-dashboard.empty-state title="Belum ada semester" message="Pilih Tambah semester untuk membuat semester baru." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Periode</th><th>Mulai</th><th>Selesai</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($periods as $period)
                            <tr>
                                <td><span class="cell-primary">{{ $period->name }}</span></td>
                                <td>{{ \Illuminate\Support\Carbon::parse($period->starts_on)->format('d/m/Y') }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($period->ends_on)->format('d/m/Y') }}</td>
                                <td><x-dashboard.status-badge :status="$period->is_active ? 'active' : 'inactive'" /></td>
                                <td>
                                    <div class="table-actions">
                                        <a class="button button--small" href="{{ route('admin.academic-periods.edit', $period->id) }}">Ubah</a>
                                        @unless ($period->is_active)
                                            <form method="POST" action="{{ route('admin.academic-periods.activate', $period->id) }}"
                                                onsubmit="return confirm('Jadikan semester ini sebagai semester aktif?')">
                                                @csrf
                                                @method('PATCH')
                                                <button class="button button--small button--primary" type="submit">Aktifkan</button>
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
                <span>Menampilkan {{ $periods->firstItem() }}–{{ $periods->lastItem() }} dari {{ $periods->total() }}</span>
                {{ $periods->links() }}
            </div>
        @endif
    </x-dashboard.panel>
@endsection
