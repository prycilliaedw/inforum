@extends('layouts.dashboard')

@section('content')
    <div class="stats-grid stats-grid-wide">
        @foreach ($stats as $stat)
            <x-dashboard.stat-card :label="$stat['label']" :value="$stat['value']"
                :description="$stat['description']" :symbol="$stat['symbol']" />
        @endforeach
    </div>

    <div class="dashboard-grid">
        <x-dashboard.panel title="Semester aktif" description="Semester yang sedang digunakan saat ini.">
            @if ($activePeriod)
                <div class="detail-list">
                    <div class="detail-row"><span>Nama semester</span><strong>{{ $activePeriod->name }}</strong></div>
                    <div class="detail-row"><span>Dimulai</span><strong>{{ \Illuminate\Support\Carbon::parse($activePeriod->starts_on)->format('d/m/Y') }}</strong></div>
                    <div class="detail-row"><span>Berakhir</span><strong>{{ \Illuminate\Support\Carbon::parse($activePeriod->ends_on)->format('d/m/Y') }}</strong></div>
                </div>
            @else
                <x-dashboard.empty-state title="Belum ada semester aktif"
                    message="Tambahkan semester, lalu pilih Aktifkan pada daftar semester." />
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Hasil impor data" description="Jumlah data yang berhasil dan gagal dimasukkan.">
            <div class="detail-list">
                <div class="detail-row"><span>Proses impor</span><strong>{{ number_format($importSummary['batches']) }}</strong></div>
                <div class="detail-row"><span>Data gagal dimasukkan</span><strong>{{ number_format($importSummary['failedRows']) }}</strong></div>
                <div class="detail-row"><span>Kesalahan ditemukan</span><strong>{{ number_format($importSummary['errors']) }}</strong></div>
            </div>
        </x-dashboard.panel>

        <x-dashboard.panel title="Akun terbaru" description="Akun yang baru ditambahkan ke sistem.">
            @if ($recentUsers->isEmpty())
                <x-dashboard.empty-state message="Belum ada akun tambahan." />
            @else
                <x-dashboard.table :headers="['Pengguna', 'Peran', 'Status']">
                    @foreach ($recentUsers as $account)
                        <tr>
                            <td><span class="cell-primary">{{ $account->name }}</span><span class="cell-secondary">{{ $account->username }}</span></td>
                            <td>{{ $account->role_label ?? '—' }}</td>
                            <td><x-dashboard.status-badge :status="$account->is_active ? 'active' : 'inactive'" /></td>
                        </tr>
                    @endforeach
                </x-dashboard.table>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Aktivitas terbaru" description="Perubahan yang baru dilakukan di sistem.">
            @if ($recentActivity->isEmpty())
                <x-dashboard.empty-state message="Belum ada catatan aktivitas." />
            @else
                <div class="item-list">
                    @foreach ($recentActivity as $activity)
                        @php
                            $actionLabel = match ($activity->action) {
                                'created' => 'Data ditambahkan',
                                'updated' => 'Data diubah',
                                'deleted' => 'Data dihapus',
                                'scheduled' => 'Jadwal dibuat',
                                'cancelled' => 'Jadwal dibatalkan',
                                'submitted' => 'Permintaan dikirim',
                                'target_added' => 'Penerima ditambahkan',
                                default => 'Aktivitas sistem',
                            };
                            $moduleLabel = match ($activity->module) {
                                'users' => 'akun pengguna',
                                'academic_periods' => 'semester',
                                'master_data' => 'data akademik',
                                'announcements' => 'pengumuman',
                                'service_requests' => 'layanan mahasiswa',
                                'schedules' => 'jadwal',
                                'exams' => 'ujian',
                                'supervision' => 'bimbingan',
                                default => 'data sistem',
                            };
                        @endphp
                        <article class="item-row">
                            <div>
                                <strong>{{ $actionLabel }} · {{ $moduleLabel }}</strong>
                                <p>Dilakukan oleh {{ $activity->user_name ?? 'pengguna sistem' }}.</p>
                            </div>
                            <time>{{ \Illuminate\Support\Carbon::parse($activity->created_at)->format('d/m/Y H:i') }}</time>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Impor data terbaru" description="Status hasil impor data terakhir.">
            @if ($recentImports->isEmpty())
                <x-dashboard.empty-state message="Belum ada data yang diimpor." />
            @else
                <x-dashboard.table :headers="['Data', 'Hasil', 'Status']">
                    @foreach ($recentImports as $batch)
                        <tr>
                            <td><span class="cell-primary">{{ ['users' => 'Akun pengguna', 'students' => 'Data mahasiswa', 'lecturers' => 'Data dosen', 'courses' => 'Mata kuliah'][$batch->entity_type] ?? 'Data akademik' }}</span><span class="cell-secondary">Berkas: {{ $batch->file_name }} · Pengimpor: {{ $batch->importer_name ?? '—' }}</span></td>
                            <td>{{ number_format($batch->successful_rows) }} dari {{ number_format($batch->total_rows) }} data berhasil<br><span class="cell-secondary">{{ number_format($batch->failed_rows) }} data gagal</span></td>
                            <td><x-dashboard.status-badge :status="$batch->status" /></td>
                        </tr>
                    @endforeach
                </x-dashboard.table>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Menu administrasi" description="Pilih bagian yang ingin Anda kelola.">
            <div class="quick-actions">
                <a class="quick-action" href="{{ route('admin.users.index') }}">
                    <span><strong>Kelola pengguna</strong><small>Cari dan atur akun pengguna</small></span>
                </a>
                <a class="quick-action" href="{{ route('admin.academic-periods.index') }}">
                    <span><strong>Kelola semester</strong><small>Atur semester dan riwayatnya</small></span>
                </a>
                <a class="quick-action" href="{{ route('admin.master-data.catalogs') }}">
                    <span><strong>Data akademik</strong><small>Atur daftar data program studi</small></span>
                </a>
            </div>
        </x-dashboard.panel>
    </div>
@endsection
