@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <strong>Periksa kembali data pendaftaran ujian.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <x-dashboard.panel title="Daftarkan ujian proyek" description="Pilih proyek dan jenis ujian. Petugas akan memeriksa berkas Anda.">
        @if ($projects->isEmpty())
            <x-dashboard.empty-state title="Belum ada proyek aktif" message="Registrasi ujian tersedia setelah Anda bergabung dalam proyek aktif." />
        @else
            <form method="POST" action="{{ route('student.exams.registrations.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="project_assignment_id">Proyek kelompok</label>
                        <select id="project_assignment_id" name="project_assignment_id" required>
                            <option value="">Pilih proyek</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected((string) old('project_assignment_id') === (string) $project->id)>{{ $project->title }} | {{ $project->project_type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="exam_type">Jenis ujian</label>
                        <select id="exam_type" name="exam_type" required>
                            <option value="">Pilih jenis</option>
                            @foreach ($examTypes as $type)
                                <option value="{{ $type }}" @selected(old('exam_type') === $type)><x-dashboard.exam-type :type="$type" /></option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-actions"><button class="button button--primary" type="submit">Daftarkan ujian</button></div>
            </form>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Status ujian proyek" description="Periksa status berkas, jadwal, dan ruangan ujian.">
        @if ($registrations->isEmpty())
            <x-dashboard.empty-state title="Belum ada ujian terdaftar" message="Pendaftaran ujian kelompok akan muncul di sini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Proyek</th><th>Jenis ujian</th><th>Dokumen</th><th>Jadwal</th><th>Ruangan</th></tr></thead>
                    <tbody>
                        @foreach ($registrations as $item)
                            <tr>
                                <td>{{ $item->project_title }}</td>
                                <td><x-dashboard.exam-type :type="$item->exam_type" /></td>
                                <td><x-dashboard.status-badge :status="$item->documents_status" /></td>
                                <td>
                                    @if ($item->start_at && $item->participant_id)
                                        <span class="cell-primary">{{ \Illuminate\Support\Carbon::parse($item->start_at)->format('d/m/Y H:i') }}</span>
                                        <span class="cell-secondary">s/d {{ \Illuminate\Support\Carbon::parse($item->end_at)->format('H:i') }}</span>
                                        <x-dashboard.status-badge :status="$item->schedule_status" />
                                    @else
                                        <span class="cell-secondary">Belum dijadwalkan</span>
                                    @endif
                                </td>
                                <td>{{ $item->participant_id && $item->room_name ? $item->room_code.' | '.$item->room_name : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">
                <span>Menampilkan {{ $registrations->firstItem() }}–{{ $registrations->lastItem() }} dari {{ $registrations->total() }}</span>
                {{ $registrations->links() }}
            </div>
        @endif
    </x-dashboard.panel>
@endsection
