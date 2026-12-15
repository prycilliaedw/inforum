@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <strong>Periksa kembali data pendaftaran atau jadwal ujian.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <x-dashboard.panel title="Daftarkan ujian proyek" description="Pilih proyek dan jenis ujian yang akan didaftarkan.">
        <form method="POST" action="{{ route('admin.exams.registrations.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="project_assignment_id">Proyek</label>
                    <select id="project_assignment_id" name="project_assignment_id" required>
                        <option value="">Pilih proyek aktif</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" @selected((string) old('project_assignment_id') === (string) $project->id)>{{ $project->title }} | {{ $project->project_type }} | {{ $project->period_name }}</option>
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
    </x-dashboard.panel>

    <x-dashboard.panel title="Daftar ujian" description="Periksa berkas, atur jadwal, dan pilih ruangan ujian.">
        @if ($registrations->isEmpty())
            <x-dashboard.empty-state title="Belum ada ujian terdaftar" message="Pendaftaran ujian akan muncul di sini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Proyek</th><th>Jenis / periode</th><th>Dokumen</th><th>Jadwal / ruangan</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($registrations as $item)
                            <tr>
                                <td><span class="cell-primary">{{ $item->project_title }}</span><span class="cell-secondary">{{ $item->project_type }}</span></td>
                                <td><span class="cell-primary"><x-dashboard.exam-type :type="$item->exam_type" /></span><span class="cell-secondary">{{ $item->period_name }}</span></td>
                                <td>
                                    <x-dashboard.status-badge :status="$item->documents_status" />
                                    @if ($item->documents_complete_at)
                                        <span class="cell-secondary">{{ \Illuminate\Support\Carbon::parse($item->documents_complete_at)->format('d/m/Y H:i') }}</span>
                                    @endif
                                    <form method="POST" action="{{ route('admin.exams.documents.update', $item->registration_id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <div class="field">
                                            <label for="documents-{{ $item->registration_id }}">Hasil pemeriksaan</label>
                                            <select id="documents-{{ $item->registration_id }}" name="documents_status" required>
                                                @foreach (['pending' => 'Belum diperiksa', 'complete' => 'Lengkap', 'rejected' => 'Perlu dilengkapi'] as $value => $label)
                                                    <option value="{{ $value }}" @selected($item->documents_status === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <button class="button button--small" type="submit">Simpan status</button>
                                    </form>
                                </td>
                                <td>
                                    @if ($item->schedule_id)
                                        <span class="cell-primary">{{ \Illuminate\Support\Carbon::parse($item->start_at)->format('d/m/Y H:i') }}</span>
                                        <span class="cell-secondary">s/d {{ \Illuminate\Support\Carbon::parse($item->end_at)->format('H:i') }}</span>
                                        <span class="cell-secondary">{{ $item->room_code }} | {{ $item->room_name }}</span>
                                        <x-dashboard.status-badge :status="$item->schedule_status" />
                                    @else
                                        <span class="cell-secondary">Belum dijadwalkan</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($item->schedule_status === 'scheduled')
                                        <form method="POST" action="{{ route('admin.exams.schedules.cancel', $item->schedule_id) }}"
                                            onsubmit="return confirm('Batalkan jadwal ujian dan lepaskan ruangannya?')">
                                            @csrf
                                            @method('PATCH')
                                            <button class="button button--small" type="submit">Batalkan jadwal</button>
                                        </form>
                                    @elseif ($item->documents_status === 'complete')
                                        <form method="POST" action="{{ route('admin.exams.schedules.store', $item->registration_id) }}">
                                            @csrf
                                            <div class="field">
                                                <label for="start-{{ $item->registration_id }}">Mulai</label>
                                                <input id="start-{{ $item->registration_id }}" type="datetime-local" name="start_at" required>
                                            </div>
                                            <div class="field">
                                                <label for="end-{{ $item->registration_id }}">Selesai</label>
                                                <input id="end-{{ $item->registration_id }}" type="datetime-local" name="end_at" required>
                                            </div>
                                            <div class="field">
                                                <label for="room-{{ $item->registration_id }}">Ruangan</label>
                                                <select id="room-{{ $item->registration_id }}" name="room_id" required>
                                                    <option value="">Pilih ruangan</option>
                                                    @foreach ($rooms as $room)
                                                        <option value="{{ $room->id }}">{{ $room->code }} | {{ $room->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <button class="button button--small button--primary" type="submit">Jadwalkan</button>
                                        </form>
                                    @else
                                        <span class="cell-secondary">Dokumen harus lengkap sebelum penjadwalan.</span>
                                    @endif
                                </td>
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
