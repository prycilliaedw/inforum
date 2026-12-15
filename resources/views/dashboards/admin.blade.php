@extends('layouts.dashboard')

@section('content')
    <div class="stats-grid stats-grid-wide">
        @foreach ($stats as $stat)
            <x-dashboard.stat-card :label="$stat['label']" :value="$stat['value']"
                :description="$stat['description']" :symbol="$stat['symbol']" />
        @endforeach
    </div>

    <div class="dashboard-grid">
        <x-dashboard.panel title="Permintaan layanan terbaru" description="Permintaan mahasiswa yang masuk.">
            @if ($serviceRequests->isEmpty())
                <x-dashboard.empty-state message="Belum ada permintaan layanan." />
            @else
                <x-dashboard.table :headers="['Referensi', 'Mahasiswa', 'Layanan', 'Status']">
                    @foreach ($serviceRequests as $request)
                        <tr>
                            <td><span class="cell-primary cell-nowrap">{{ $request->reference_number }}</span><span class="cell-secondary">{{ \Illuminate\Support\Carbon::parse($request->created_at)->format('d/m/Y') }}</span></td>
                            <td>{{ $request->student_name }}</td>
                            <td>{{ $request->service_name }}</td>
                            <td><x-dashboard.status-badge :status="$request->status" /></td>
                        </tr>
                    @endforeach
                </x-dashboard.table>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Jadwal ujian mendatang" description="Ujian yang jadwalnya sudah ditetapkan.">
            @if ($upcomingExams->isEmpty())
                <x-dashboard.empty-state message="Belum ada jadwal ujian mendatang." />
            @else
                <div class="item-list">
                    @foreach ($upcomingExams as $exam)
                        <article class="item-row">
                            <div>
                                <strong>{{ $exam->project_title }}</strong>
                                <p><x-dashboard.exam-type :type="$exam->exam_type" /></p>
                            </div>
                            <time>{{ \Illuminate\Support\Carbon::parse($exam->start_at)->format('d/m/Y H:i') }}</time>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Ruangan yang dipesan" description="Pemesanan ruangan terbaru untuk kegiatan akademik.">
            @if ($recentReservations->isEmpty())
                <x-dashboard.empty-state message="Belum ada reservasi ruang." />
            @else
                <x-dashboard.table :headers="['Ruang', 'Dibuat', 'Status']">
                    @foreach ($recentReservations as $reservation)
                        <tr>
                            <td><span class="cell-primary">{{ $reservation->room_name }}</span><span class="cell-secondary">{{ $reservation->room_code }}</span></td>
                            <td>{{ \Illuminate\Support\Carbon::parse($reservation->created_at)->format('d/m/Y H:i') }}</td>
                            <td><x-dashboard.status-badge :status="$reservation->status" /></td>
                        </tr>
                    @endforeach
                </x-dashboard.table>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Catatan bimbingan menunggu pemeriksaan" description="Catatan yang perlu diperiksa oleh petugas.">
            @if ($pendingReviews->isEmpty())
                <x-dashboard.empty-state message="Tidak ada catatan bimbingan yang perlu diperiksa." />
            @else
                <div class="item-list">
                    @foreach ($pendingReviews as $review)
                        <article class="item-row">
                            <div>
                                <strong>{{ $review->project_title }}</strong>
                                <p>Dosen: {{ $review->lecturer_name }} · Catatan ke-{{ $review->version_number }}</p>
                            </div>
                            <time>{{ \Illuminate\Support\Carbon::parse($review->created_at)->format('d/m/Y') }}</time>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Pengumuman terbaru" description="Pengumuman yang sedang berlaku.">
            @if ($recentAnnouncements->isEmpty())
                <x-dashboard.empty-state message="Belum ada pengumuman yang terbit." />
            @else
                <div class="item-list">
                    @foreach ($recentAnnouncements as $announcement)
                        <article class="item-row">
                            <div>
                                <strong>{{ $announcement->title }}</strong>
                                <p>{{ $announcement->category_name ?? 'Tanpa kategori' }}</p>
                            </div>
                            <time>{{ \Illuminate\Support\Carbon::parse($announcement->published_at)->format('d/m/Y') }}</time>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Permintaan layanan mahasiswa" description="Buka daftar permintaan yang perlu ditangani.">
            <a class="quick-action" href="{{ route('admin.service-requests.index') }}">
                <span><strong>Antrean permintaan layanan</strong><small>Filter, tinjau, dan perbarui status</small></span>
            </a>
        </x-dashboard.panel>
    </div>
@endsection
