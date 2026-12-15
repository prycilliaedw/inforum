@extends('layouts.dashboard')

@section('content')
    <div class="stats-grid">
        @foreach ($stats as $stat)
            <x-dashboard.stat-card :label="$stat['label']" :value="$stat['value']"
                :description="$stat['description']" :symbol="$stat['symbol']" />
        @endforeach
    </div>

    @if ($komtiOverview || $asdosOverview)
        <div class="assignment-grid" style="margin-bottom: 16px">
            @if ($komtiOverview)
                <section class="assignment-panel">
                    <h3>Tugas Ketua Tingkat (Komti)</h3>
                    @if ($komtiOverview['committees']->isEmpty())
                        <p>Belum ada kelas yang tercatat untuk tugas Ketua Tingkat Anda pada semester ini.</p>
                    @else
                        <div class="tag-list">
                            @foreach ($komtiOverview['committees'] as $committee)
                                <span class="tag">{{ $committee->cohort_name }} · Kelas {{ $committee->section_name }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if ($komtiOverview['schedules']->isNotEmpty())
                        <p style="margin-top: 10px">Ada {{ $komtiOverview['schedules']->count() }} jadwal mendatang untuk kelas tersebut.</p>
                    @endif
                </section>
            @endif

            @if ($asdosOverview)
                <section class="assignment-panel">
                    <h3>Tugas Asisten Dosen (Asdos)</h3>
                    @if ($asdosOverview['offerings']->isEmpty())
                        <p>Belum ada jadwal praktikum untuk tugas Asisten Dosen Anda.</p>
                    @else
                        <div class="tag-list">
                            @foreach ($asdosOverview['offerings'] as $offering)
                                <span class="tag">{{ $offering->course_code }} · {{ $offering->practical_name }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if ($asdosOverview['schedules']->isNotEmpty())
                        <p style="margin-top: 10px">Ada {{ $asdosOverview['schedules']->count() }} jadwal praktikum mendatang.</p>
                    @endif
                </section>
            @endif
        </div>
    @endif

    <div class="dashboard-grid">
        <x-dashboard.panel title="Jadwal kelas hari ini" description="Jadwal untuk kelas dan semester Anda.">
            @if ($todayClasses->isEmpty())
                <x-dashboard.empty-state message="Tidak ada jadwal kelas terjadwal hari ini." />
            @else
                <div class="item-list">
                    @foreach ($todayClasses as $session)
                        <article class="item-row">
                            <div>
                                <strong>{{ $session->course_name }}</strong>
                                <p>{{ \Illuminate\Support\Carbon::parse($session->start_at)->format('H:i') }} sampai {{ \Illuminate\Support\Carbon::parse($session->end_at)->format('H:i') }}; ruang: {{ $session->room_name ?? 'belum ditentukan' }}</p>
                            </div>
                            <span class="text-small">{{ $session->course_code }}</span>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Jadwal praktikum mendatang" description="Praktikum untuk kelompok Anda.">
            @if ($upcomingPracticals->isEmpty())
                <x-dashboard.empty-state message="Belum ada sesi praktikum mendatang." />
            @else
                <div class="item-list">
                    @foreach ($upcomingPracticals as $session)
                        <article class="item-row">
                            <div>
                                <strong>{{ $session->practical_name }}</strong>
                                <p>{{ $session->course_name }}; ruang: {{ $session->room_name ?? 'belum ditentukan' }}</p>
                            </div>
                            <time>{{ \Illuminate\Support\Carbon::parse($session->start_at)->format('d/m H:i') }}</time>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Mata kuliah Anda" description="Mata kuliah pada semester ini.">
            @if ($courses->isEmpty())
                <x-dashboard.empty-state message="Belum ada mata kuliah pada semester Anda." />
            @else
                <x-dashboard.table :headers="['Mata kuliah', 'SKS']">
                    @foreach ($courses as $course)
                        <tr><td><span class="cell-primary">{{ $course->name }}</span><span class="cell-secondary">{{ $course->code }}</span></td><td>{{ $course->credits }}</td></tr>
                    @endforeach
                </x-dashboard.table>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Permintaan layanan Anda" description="Lihat perkembangan permintaan yang Anda kirim.">
            @if ($serviceRequests->isEmpty())
                <x-dashboard.empty-state message="Belum ada permintaan layanan." />
            @else
                <x-dashboard.table :headers="['Layanan', 'Diajukan', 'Status']">
                    @foreach ($serviceRequests as $request)
                        <tr>
                            <td><span class="cell-primary">{{ $request->service_name }}</span><span class="cell-secondary">{{ $request->reference_number }}</span></td>
                            <td>{{ \Illuminate\Support\Carbon::parse($request->created_at)->format('d/m/Y') }}</td>
                            <td><x-dashboard.status-badge :status="$request->status" /></td>
                        </tr>
                    @endforeach
                </x-dashboard.table>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Proyek akhir Anda" description="Lihat judul proyek dan dosen pembimbing.">
            @if ($project)
                <div class="detail-list">
                    <div class="detail-row"><span>Judul</span><strong>{{ $project->title }}</strong></div>
                    <div class="detail-row"><span>Jenis</span><strong>{{ $project->project_type }}</strong></div>
                    <div class="detail-row"><span>Pembimbing</span><strong>{{ $project->supervisor_name ?? 'Belum ditetapkan' }}</strong></div>
                    <div class="detail-row"><span>Status</span><strong><x-dashboard.status-badge :status="$project->status" /></strong></div>
                </div>
                @if ($projectMembers->isNotEmpty())
                    <p class="text-small" style="margin-top: 12px">Anggota</p>
                    <div class="tag-list">
                        @foreach ($projectMembers as $member)
                            <span class="tag">{{ $member->name }}; peran: {{ $member->member_role }}</span>
                        @endforeach
                    </div>
                @endif
            @else
                <x-dashboard.empty-state message="Belum ada proyek aktif yang ditautkan ke akun Anda." />
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Antrean bimbingan" description="Lihat status permintaan jadwal bimbingan Anda.">
            @if ($queueRequests->isEmpty())
                <x-dashboard.empty-state message="Belum ada permintaan jadwal bimbingan." />
            @else
                <div class="item-list">
                    @foreach ($queueRequests as $request)
                        <article class="item-row">
                            <div>
                                <strong>{{ $request->session_title }}</strong>
                                <p>{{ $request->project_title ?? 'Individu' }} · Dosen: {{ $request->lecturer_name }}</p>
                                <p>Nomor antrean: {{ $request->queue_number !== null ? sprintf('%03d', $request->queue_number) : 'Belum ditetapkan' }}</p>
                            </div>
                            <x-dashboard.status-badge :status="$request->status" />
                        </article>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Riwayat bimbingan" description="Catatan bimbingan untuk proyek Anda.">
            @if ($supervisionRecords->isEmpty())
                <x-dashboard.empty-state message="Belum ada catatan bimbingan untuk proyek Anda." />
            @else
                <div class="item-list">
                    @foreach ($supervisionRecords as $record)
                        <article class="item-row">
                            <div>
                                <strong>{{ $record->project_title }}</strong>
                                <p>Dosen: {{ $record->lecturer_name ?? 'belum ditetapkan' }}; tanggal: {{ \Illuminate\Support\Carbon::parse($record->supervised_at)->format('d/m/Y H:i') }}</p>
                            </div>
                            <x-dashboard.status-badge :status="$record->status" />
                        </article>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Ujian proyek Anda" description="Lihat jadwal dan status berkas ujian.">
            @if ($examSchedules->isEmpty())
                <x-dashboard.empty-state message="Belum ada jadwal ujian mendatang untuk proyek Anda." />
            @else
                <div class="item-list">
                    @foreach ($examSchedules as $exam)
                        <article class="item-row">
                            <div>
                                <strong>{{ $exam->project_title }} · <x-dashboard.exam-type :type="$exam->exam_type" /></strong>
                                <p>Status dokumen: <x-dashboard.status-badge :status="$exam->documents_status" /></p>
                            </div>
                            <time>{{ \Illuminate\Support\Carbon::parse($exam->start_at)->format('d/m/Y H:i') }}</time>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Pengumuman untuk Anda" description="Informasi terbaru dari program studi.">
            <x-slot:heading>
                <span class="unread-count">{{ number_format($unreadAnnouncements) }} belum dibaca</span>
            </x-slot:heading>
            @if ($announcements->isEmpty())
                <x-dashboard.empty-state message="Belum ada pengumuman untuk Anda." />
            @else
                <div class="item-list">
                    @foreach ($announcements as $announcement)
                        <article class="item-row">
                            <div>
                                <a href="{{ route('student.announcements.index') }}"><strong>{{ $announcement->title }}</strong></a>
                                <p>{{ \Illuminate\Support\Str::limit(strip_tags($announcement->body), 100) }}</p>
                            </div>
                            <time>{{ \Illuminate\Support\Carbon::parse($announcement->published_at)->format('d/m/Y') }}</time>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Layanan akademik" description="Ajukan layanan atau periksa permintaan Anda.">
            <div class="quick-actions">
                <a class="quick-action" href="{{ route('student.queues.index') }}">
                    <span><strong>Daftar antrean bimbingan</strong><small>Pilih sesi dosen yang tersedia</small></span>
                </a>
                <a class="quick-action" href="{{ route('student.service-requests.create') }}">
                    <span><strong>Ajukan layanan</strong><small>Kirim permintaan baru</small></span>
                </a>
                <a class="quick-action" href="{{ route('student.service-requests.index') }}">
                    <span><strong>Permintaan saya</strong><small>Lihat perkembangan permintaan</small></span>
                </a>
            </div>
        </x-dashboard.panel>
    </div>
@endsection
