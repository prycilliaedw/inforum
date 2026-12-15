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
        <x-dashboard.panel title="Detail permintaan" description="Keperluan layanan yang disampaikan mahasiswa.">
            <div class="detail-grid">
                <div class="detail-card"><small>Referensi</small><strong>{{ $item->reference_number }}</strong></div>
                <div class="detail-card"><small>Jenis layanan</small><strong>{{ $item->service_name }}</strong></div>
                <div class="detail-card"><small>Mahasiswa</small><strong>{{ $item->student_name }} · {{ $item->username }}</strong></div>
                <div class="detail-card"><small>Status saat ini</small><strong><x-dashboard.status-badge :status="$item->status" /></strong></div>
                <div class="detail-card field--full"><small>Tujuan</small><strong>{{ $item->purpose }}</strong></div>
                @if ($item->admin_notes)
                    <div class="detail-card field--full"><small>Catatan terakhir</small><strong>{{ $item->admin_notes }}</strong></div>
                @endif
            </div>
        </x-dashboard.panel>

        <x-dashboard.panel title="Tindak lanjut" description="Pilih status. Jika ditolak, tulis alasannya pada catatan.">
            <form method="POST" action="{{ route('admin.service-requests.update', $item->id) }}">
                @csrf
                @method('PATCH')
                <div class="form-grid">
                    <div class="field">
                        <label for="status">Status baru</label>
                        <select id="status" name="status" required>
                            @foreach (['in_review', 'completed', 'rejected'] as $status)
                                <option value="{{ $status }}" @selected(old('status', $item->status) === $status)>{{ ['in_review' => 'Sedang ditangani', 'completed' => 'Selesai', 'rejected' => 'Ditolak'][$status] ?? 'Status lain' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field field--full">
                        <label for="admin_notes">Catatan</label>
                        <textarea id="admin_notes" name="admin_notes" maxlength="5000">{{ old('admin_notes', $item->admin_notes) }}</textarea>
                        @error('admin_notes')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="form-actions">
                    <button class="button button--primary" type="submit">Simpan tindak lanjut</button>
                    <a class="button" href="{{ route('admin.service-requests.index') }}">Kembali</a>
                </div>
            </form>
        </x-dashboard.panel>
    </div>
@endsection
