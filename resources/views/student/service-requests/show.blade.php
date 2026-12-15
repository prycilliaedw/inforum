@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    <x-dashboard.panel title="Status permintaan" description="Perkembangan permintaan layanan Anda.">
        <div class="detail-grid">
            <div class="detail-card"><small>Nomor referensi</small><strong>{{ $item->reference_number }}</strong></div>
            <div class="detail-card"><small>Jenis layanan</small><strong>{{ $item->service_name }}</strong></div>
            <div class="detail-card"><small>Status</small><strong><x-dashboard.status-badge :status="$item->status" /></strong></div>
            <div class="detail-card"><small>Diajukan</small><strong>{{ \Illuminate\Support\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}</strong></div>
            <div class="detail-card"><small>Diproses oleh</small><strong>{{ $item->processed_by ? 'Administrasi Prodi' : 'Belum diproses' }}</strong></div>
            <div class="detail-card"><small>Terakhir diproses</small><strong>{{ $item->processed_at ? \Illuminate\Support\Carbon::parse($item->processed_at)->format('d/m/Y H:i') : '—' }}</strong></div>
            <div class="detail-card field--full"><small>Tujuan</small><strong>{{ $item->purpose }}</strong></div>
            @if ($item->admin_notes)
                <div class="detail-card field--full"><small>Catatan Administrasi Prodi</small><strong>{{ $item->admin_notes }}</strong></div>
            @endif
        </div>
        <div class="form-actions"><a class="button" href="{{ route('student.service-requests.index') }}">Kembali ke permintaan saya</a></div>
    </x-dashboard.panel>
@endsection
