@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    <x-dashboard.panel title="Antrean layanan" description="Daftar permintaan layanan dari mahasiswa.">
        <form class="filter-row" method="GET" action="{{ route('admin.service-requests.index') }}">
            <div class="field">
                <label for="q">Cari referensi atau mahasiswa</label>
                <input id="q" name="q" value="{{ request('q') }}" maxlength="150">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    @foreach (['submitted', 'in_review', 'completed', 'rejected'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ['submitted' => 'Diajukan', 'in_review' => 'Sedang ditangani', 'completed' => 'Selesai', 'rejected' => 'Ditolak'][$status] ?? 'Status lain' }}</option>
                    @endforeach
                </select>
            </div>
            <button class="button button--primary" type="submit">Terapkan filter</button>
            <a class="button" href="{{ route('admin.service-requests.index') }}">Hapus filter</a>
        </form>

        @if ($requests->isEmpty())
            <x-dashboard.empty-state title="Tidak ada permintaan" message="Permintaan mahasiswa yang masuk akan tampil di sini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Referensi</th><th>Mahasiswa</th><th>Layanan</th><th>Diajukan</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($requests as $item)
                            <tr>
                                <td><span class="cell-nowrap">{{ $item->reference_number }}</span></td>
                                <td><span class="cell-primary">{{ $item->student_name }}</span><span class="cell-secondary">{{ $item->username }}</span></td>
                                <td>{{ $item->service_name }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($item->created_at)->format('d/m/Y') }}</td>
                                <td><x-dashboard.status-badge :status="$item->status" /></td>
                                <td><a class="button button--small" href="{{ route('admin.service-requests.show', $item->id) }}">Tinjau</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">
                <span>Menampilkan {{ $requests->firstItem() }}–{{ $requests->lastItem() }} dari {{ $requests->total() }}</span>
                {{ $requests->links() }}
            </div>
        @endif
    </x-dashboard.panel>
@endsection
