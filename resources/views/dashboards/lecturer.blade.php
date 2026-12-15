@extends('layouts.dashboard')

@section('content')
    @if ($assignments->isNotEmpty())
        <x-dashboard.panel title="Tugas tambahan Anda" description="Tugas yang diberikan kepada Anda.">
            <div class="tag-list">
                @foreach ($assignments as $assignment)
                    <span class="tag">{{ $assignment->name }}</span>
                @endforeach
            </div>
        </x-dashboard.panel>
        <div style="height: 16px"></div>
    @endif

    <div class="stats-grid">
        @foreach ($stats as $stat)
            <x-dashboard.stat-card :label="$stat['label']" :value="$stat['value']"
                :description="$stat['description']" :symbol="$stat['symbol']" />
        @endforeach
    </div>

    @if ($kaprodiOverview || $kepalaLabOverview)
        <div class="assignment-grid" style="margin-bottom: 16px">
            @if ($kaprodiOverview)
                <section class="assignment-panel">
                    <h3>Data Ketua Program Studi</h3>
                    <div class="detail-list">
                        <div class="detail-row"><span>Mahasiswa</span><strong>{{ number_format($kaprodiOverview['students']) }}</strong></div>
                        <div class="detail-row"><span>Dosen</span><strong>{{ number_format($kaprodiOverview['lecturers']) }}</strong></div>
                    </div>
                    <p style="margin-top: 9px">Data kinerja akademik belum tersedia.</p>
                </section>
            @endif

            @if ($kepalaLabOverview)
                <section class="assignment-panel">
                    <h3>Penugasan Kepala Lab</h3>
                    <p>{{ $kepalaLabOverview['message'] }}</p>
                </section>
            @endif
        </div>
    @endif

    <div class="dashboard-grid">
        <x-dashboard.panel title="Mata kuliah yang Anda ajar" description="Daftar mata kuliah dan semester mengajar Anda.">
            @if ($courses->isEmpty())
                <x-dashboard.empty-state message="Belum ada penugasan mata kuliah untuk periode ini." />
            @else
                <x-dashboard.table :headers="['Mata kuliah', 'SKS', 'Waktu mengajar']">
                    @foreach ($courses as $course)
                        <tr>
                            <td><span class="cell-primary">{{ $course->name }}</span><span class="cell-secondary">{{ $course->code }} · {{ $course->period_name ?? 'Periode tidak tersedia' }}</span></td>
                            <td>{{ $course->credits }}</td>
                            <td>{{ ['full_semester' => 'Satu semester', 'pre_midterm' => 'Sebelum UTS', 'post_midterm' => 'Setelah UTS'][$course->teaching_period] ?? 'Periode mengajar' }}</td>
                        </tr>
                    @endforeach
                </x-dashboard.table>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Jadwal kelas hari ini" description="Kelas yang Anda ajar hari ini.">
            @if ($todayClasses->isEmpty())
                <x-dashboard.empty-state message="Tidak ada sesi kelas terjadwal hari ini." />
            @else
                <div class="item-list">
                    @foreach ($todayClasses as $session)
                        <article class="item-row">
                            <div>
                                <strong>{{ $session->course_name }} · {{ $session->section_name }}</strong>
                                <p>{{ \Illuminate\Support\Carbon::parse($session->start_at)->format('H:i') }}–{{ \Illuminate\Support\Carbon::parse($session->end_at)->format('H:i') }} · {{ $session->room_name ?? 'Ruang belum ditentukan' }}</p>
                            </div>
                            <span class="text-small">{{ $session->course_code }}</span>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Jadwal praktikum mendatang" description="Praktikum untuk mata kuliah yang Anda ajar.">
            @if ($upcomingPracticals->isEmpty())
                <x-dashboard.empty-state message="Belum ada sesi praktikum mendatang yang terhubung dengan mata kuliah Anda." />
            @else
                <div class="item-list">
                    @foreach ($upcomingPracticals as $session)
                        <article class="item-row">
                            <div>
                                <strong>{{ $session->practical_name }} · {{ $session->group_name ?? 'Kelompok belum ditentukan' }}</strong>
                                <p>{{ $session->course_name }} · {{ $session->room_name ?? 'Ruang belum ditentukan' }}</p>
                            </div>
                            <time>{{ \Illuminate\Support\Carbon::parse($session->start_at)->format('d/m H:i') }}</time>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Antrean bimbingan terbaru" description="Mahasiswa yang menunggu jadwal bimbingan Anda.">
            @if ($queueRequests->isEmpty())
                <x-dashboard.empty-state message="Belum ada mahasiswa yang mengantre untuk bimbingan." />
            @else
                <x-dashboard.table :headers="['Mahasiswa / proyek', 'Sesi', 'Nomor', 'Jenis']">
                    @foreach ($queueRequests as $request)
                        <tr>
                            <td><span class="cell-primary">{{ $request->project_title ?? $request->student_name }}</span>@if ($request->project_title)<span class="cell-secondary">Perwakilan: {{ $request->student_name }}</span>@endif</td>
                            <td>{{ $request->session_title }}</td>
                            <td>{{ $request->queue_number !== null ? sprintf('%03d', $request->queue_number) : 'Belum ditetapkan' }}</td>
                            <td>{{ ['individual' => 'Individu', 'project_group' => 'Kelompok proyek'][$request->request_type] ?? 'Permintaan bimbingan' }}</td>
                        </tr>
                    @endforeach
                </x-dashboard.table>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Catatan bimbingan terbaru" description="Catatan dari pertemuan bimbingan Anda.">
            @if ($supervisionRecords->isEmpty())
                <x-dashboard.empty-state message="Belum ada catatan bimbingan." />
            @else
                <div class="item-list">
                    @foreach ($supervisionRecords as $record)
                        <article class="item-row">
                            <div>
                                <strong>{{ $record->project_title }}</strong>
                                <p>{{ \Illuminate\Support\Carbon::parse($record->supervised_at)->format('d/m/Y H:i') }}</p>
                            </div>
                            <x-dashboard.status-badge :status="$record->status" />
                        </article>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Catatan menunggu jawaban mahasiswa" description="Catatan yang perlu ditanggapi mahasiswa.">
            @if ($pendingValidations->isEmpty())
                <x-dashboard.empty-state message="Tidak ada catatan yang menunggu jawaban mahasiswa." />
            @else
                <div class="item-list">
                    @foreach ($pendingValidations as $validation)
                        <article class="item-row">
                            <div>
                                <strong>{{ $validation->project_title }}</strong>
                                <p>Catatan ke-{{ $validation->version_number }} · <x-dashboard.status-badge :status="$validation->status" /></p>
                            </div>
                            <time>{{ \Illuminate\Support\Carbon::parse($validation->created_at)->format('d/m/Y') }}</time>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Bimbingan mahasiswa" description="Periksa catatan dan kirim hasil pemeriksaan Anda.">
            <div class="quick-actions">
                <a class="quick-action" href="{{ route('lecturer.queues.index') }}">
                    <span><strong>Kelola antrean</strong><small>Buka sesi dan lihat pendaftar</small></span>
                </a>
                <a class="quick-action" href="{{ route('lecturer.supervision.index') }}">
                    <span><strong>Buka catatan bimbingan</strong><small>Kirim hasil pertemuan kepada mahasiswa</small></span>
                </a>
            </div>
        </x-dashboard.panel>
    </div>
@endsection
