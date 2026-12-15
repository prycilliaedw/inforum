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

    <x-dashboard.panel title="Sesi antrean yang tersedia">
        @if ($sessions->isEmpty())
            <x-dashboard.empty-state title="Belum ada pendaftaran terbuka" message="Periksa kembali nanti saat dosen membuka sesi antrean." />
        @else
            <div class="item-list">
                @foreach ($sessions as $session)
                    @php
                        $eligibleProjects = $projects->filter(function ($project) use ($session): bool {
                            $matchesType = $session->project_type_id === null || (int) $project->project_type_id === (int) $session->project_type_id;
                            $matchesLecturer = in_array((string) $session->lecturer_id, explode(',', (string) $project->supervisor_ids), true);

                            return $matchesType && $matchesLecturer;
                        });
                    @endphp
                    <article class="item-row queue-session-card">
                        <div class="queue-session-summary">
                            <strong>{{ $session->title }}</strong>
                            <p>Dosen: {{ $session->lecturer_name }} · Jenis proyek: {{ $session->project_type_name ?? 'Semua jenis' }}</p>
                            @if ($session->description)<p>{{ $session->description }}</p>@endif
                            <p>Pendaftaran ditutup {{ \Illuminate\Support\Carbon::parse($session->registration_closes_at)->format('d/m/Y H:i') }}.</p>
                        </div>
                        <form method="POST" action="{{ route('student.queues.store') }}" class="queue-register-form">
                            @csrf
                            <input type="hidden" name="queue_session_id" value="{{ $session->id }}">
                            <div class="form-grid">
                                <div class="field">
                                    <label for="request_type_{{ $session->id }}">Daftar sebagai</label>
                                    <select id="request_type_{{ $session->id }}" name="request_type" required>
                                        <option value="individual">Individu</option>
                                        <option value="project_group">Kelompok proyek</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="project_{{ $session->id }}">Proyek kelompok</label>
                                    <select id="project_{{ $session->id }}" name="project_assignment_id">
                                        <option value="">Pilih proyek jika mendaftar sebagai kelompok</option>
                                        @foreach ($eligibleProjects as $project)
                                            <option value="{{ $project->id }}">{{ $project->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field field--full">
                                    <label for="notes_{{ $session->id }}">Catatan (opsional)</label>
                                    <input id="notes_{{ $session->id }}" name="notes" maxlength="1000">
                                </div>
                            </div>
                            <div class="form-actions"><button class="button button--primary" type="submit">Daftar antrean</button></div>
                        </form>
                    </article>
                @endforeach
            </div>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Pendaftaran Anda dan kelompok">
        @if ($requests->isEmpty())
            <x-dashboard.empty-state title="Belum ada pendaftaran antrean" message="Pendaftaran Anda akan tampil di sini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Nomor</th><th>Sesi</th><th>Dosen</th><th>Proyek</th><th>Jenis</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($requests as $item)
                            <tr>
                                <td>{{ $item->queue_number !== null ? sprintf('%03d', $item->queue_number) : 'Menunggu nomor' }}</td>
                                <td>{{ $item->session_title }}</td>
                                <td>{{ $item->lecturer_name }}</td>
                                <td>{{ $item->project_title ?? 'Tidak ada proyek' }}</td>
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
