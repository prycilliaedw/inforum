@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    <div class="toolbar">
        <p class="text-small">Daftar ini hanya menampilkan permintaan yang diajukan oleh akun Anda.</p>
        <a class="button button--primary" href="{{ route('student.service-requests.create') }}">Ajukan layanan</a>
    </div>

    <x-dashboard.panel title="Riwayat permintaan" description="Periksa status layanan yang Anda ajukan.">
        @if ($requests->isEmpty())
            <x-dashboard.empty-state title="Belum ada permintaan" message="Ajukan layanan untuk memulai proses administrasi akademik." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Referensi</th><th>Layanan</th><th>Diajukan</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($requests as $item)
                            <tr>
                                <td><span class="cell-primary cell-nowrap">{{ $item->reference_number }}</span></td>
                                <td>{{ $item->service_name }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($item->created_at)->format('d/m/Y') }}</td>
                                <td><x-dashboard.status-badge :status="$item->status" /></td>
                                <td><a class="button button--small" href="{{ route('student.service-requests.show', $item->id) }}">Lihat</a></td>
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
