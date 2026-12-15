@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <x-dashboard.panel title="Buka sesi antrean">
        <form method="POST" action="{{ route('lecturer.queues.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field field--full">
                    <label for="title">Nama sesi</label>
                    <input id="title" name="title" value="{{ old('title') }}" maxlength="150" required>
                </div>
                <div class="field">
                    <label for="project_type_id">Jenis proyek (opsional)</label>
                    <select id="project_type_id" name="project_type_id">
                        <option value="">Semua jenis proyek</option>
                        @foreach ($projectTypes as $type)
                            <option value="{{ $type->id }}" @selected((string) old('project_type_id') === (string) $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="description">Keterangan (opsional)</label>
                    <input id="description" name="description" value="{{ old('description') }}" maxlength="2000">
                </div>
                <div class="field">
                    <label for="registration_opens_at">Pendaftaran dibuka</label>
                    <input id="registration_opens_at" type="datetime-local" name="registration_opens_at" value="{{ old('registration_opens_at') }}" required>
                </div>
                <div class="field">
                    <label for="registration_closes_at">Pendaftaran ditutup</label>
                    <input id="registration_closes_at" type="datetime-local" name="registration_closes_at" value="{{ old('registration_closes_at') }}" required>
                </div>
                <div class="field field--full">
                    <label for="starts_at">Waktu sesi dimulai (opsional)</label>
                    <input id="starts_at" type="datetime-local" name="starts_at" value="{{ old('starts_at') }}">
                </div>
            </div>
            <div class="form-actions"><button class="button button--primary" type="submit">Buka sesi antrean</button></div>
        </form>

        <h3 class="subsection-title">Sesi yang Anda kelola</h3>
        @if ($sessions->isEmpty())
            <x-dashboard.empty-state title="Belum ada sesi antrean" message="Sesi yang Anda buat akan tampil di sini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Sesi</th><th>Jenis proyek</th><th>Pendaftar</th><th>Pendaftaran</th><th>Status</th><th>Tindakan</th></tr></thead>
                    <tbody>
                        @foreach ($sessions as $session)
                            <tr>
                                <td><span class="cell-primary">{{ $session->title }}</span><span class="cell-secondary">Mulai: {{ $session->starts_at ? \Illuminate\Support\Carbon::parse($session->starts_at)->format('d/m/Y H:i') : 'Belum ditentukan' }}</span></td>
                                <td>{{ $session->project_type_name ?? 'Semua jenis' }}</td>
                                <td>{{ $session->request_count }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($session->registration_opens_at)->format('d/m/Y H:i') }}–{{ \Illuminate\Support\Carbon::parse($session->registration_closes_at)->format('d/m/Y H:i') }}</td>
                                <td>{{ ['open' => 'Dibuka', 'draft' => 'Belum dibuka', 'closed' => 'Ditutup', 'completed' => 'Selesai'][$session->status] ?? 'Status lain' }}</td>
                                <td>
                                    @if ($session->status === 'open')
                                        <form method="POST" action="{{ route('lecturer.queues.close', $session->id) }}" onsubmit="return confirm('Tutup pendaftaran sesi ini?')">
                                            @csrf @method('PATCH')
                                            <button class="button button--small" type="submit">Tutup pendaftaran</button>
                                        </form>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $sessions->links() }}</div>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Pendaftar antrean">
        @if ($requests->isEmpty())
            <x-dashboard.empty-state title="Belum ada pendaftar" message="Pendaftar dari sesi antrean Anda akan tampil di sini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Nomor</th><th>Mahasiswa / proyek</th><th>Sesi</th><th>Jenis pendaftaran</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($requests as $item)
                            <tr>
                                <td>{{ $item->queue_number !== null ? sprintf('%03d', $item->queue_number) : 'Belum ditetapkan' }}</td>
                                <td><span class="cell-primary">{{ $item->project_title ?? $item->student_name }}</span>@if ($item->project_title)<span class="cell-secondary">Perwakilan: {{ $item->student_name }}</span>@endif</td>
                                <td>{{ $item->session_title }}</td>
                                <td>{{ $item->request_type === 'project_group' ? 'Kelompok proyek' : 'Individu' }}</td>
                                <td><x-dashboard.status-badge :status="$item->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination"><span>Menampilkan {{ $requests->firstItem() }} sampai {{ $requests->lastItem() }} dari {{ $requests->total() }}</span>{{ $requests->links() }}</div>
        @endif
    </x-dashboard.panel>
@endsection
