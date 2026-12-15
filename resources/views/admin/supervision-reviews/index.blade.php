@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <strong>Periksa kembali data pemeriksaan.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <x-dashboard.panel title="Catatan bimbingan terbaru" description="Periksa kelengkapan catatan dari dosen dan tanggapan mahasiswa.">
        @if ($validations->isEmpty())
            <x-dashboard.empty-state title="Belum ada catatan bimbingan" message="Catatan dosen akan muncul di sini untuk diperiksa." />
        @else
            @foreach ($validations as $item)
                <article class="detail-section">
                    <div class="toolbar">
                        <div>
                            <strong>{{ $item->project_title }}</strong>
                            <p class="text-small">Mahasiswa: {{ $item->student_names ?: 'Nama belum tersedia' }}</p>
                            <p class="text-small">Dosen: {{ $item->lecturer_name }} · Tanggal: {{ \Illuminate\Support\Carbon::parse($item->supervised_at)->format('d/m/Y H:i') }}</p>
                        </div>
                        <x-dashboard.status-badge :status="$item->validation_status" />
                    </div>
                    <p class="text-small"><strong>Catatan dosen:</strong> {{ $item->validation_notes }}</p>
                    @if ($item->response_status)
                        <p class="text-small"><strong>Respons mahasiswa:</strong> <x-dashboard.status-badge :status="$item->response_status" />
                            @if ($item->response_notes) — {{ $item->response_notes }} @endif
                        </p>
                    @else
                        <p class="text-small">Belum ada respons mahasiswa.</p>
                    @endif
                    <form method="POST" action="{{ route('admin.supervision-reviews.update', $item->validation_id) }}">
                        @csrf
                        @method('PUT')
                        <div class="form-grid">
                            <div class="field">
                                <label for="review-status-{{ $item->validation_id }}">Hasil pemeriksaan berkas</label>
                                <select id="review-status-{{ $item->validation_id }}" name="status" required>
                                    @foreach (['pending' => 'Belum ditinjau', 'complete' => 'Lengkap', 'incomplete' => 'Belum lengkap'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('status', $item->review_status ?? 'pending') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="review-notes-{{ $item->validation_id }}">Catatan untuk mahasiswa (jika perlu)</label>
                                <textarea id="review-notes-{{ $item->validation_id }}" name="notes" maxlength="5000">{{ old('notes', $item->review_notes) }}</textarea>
                            </div>
                        </div>
                        <div class="form-actions"><button class="button button--primary" type="submit">Simpan hasil pemeriksaan</button></div>
                    </form>
                </article>
            @endforeach
            <div class="pagination">
                <span>Menampilkan {{ $validations->firstItem() }}–{{ $validations->lastItem() }} dari {{ $validations->total() }}</span>
                {{ $validations->links() }}
            </div>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Laporan perbedaan catatan" description="Baca laporan mahasiswa dan lihat apakah sudah ditangani.">
        @if ($discrepancies->isEmpty())
            <x-dashboard.empty-state title="Belum ada laporan perbedaan" message="Laporan dari mahasiswa akan muncul di sini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Proyek</th><th>Versi</th><th>Pelapor</th><th>Deskripsi</th><th>Status</th><th>Ditangani</th></tr></thead>
                    <tbody>
                        @foreach ($discrepancies as $item)
                            <tr>
                                <td>{{ $item->project_title }}</td>
                                <td>{{ $item->version_number }}</td>
                                <td>{{ $item->student_name }}</td>
                                <td>{{ $item->description }}</td>
                                <td><x-dashboard.status-badge :status="$item->status" /></td>
                                <td>{{ $item->resolved_at ? \Illuminate\Support\Carbon::parse($item->resolved_at)->format('d/m/Y H:i') : 'Belum diselesaikan' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">
                <span>Menampilkan {{ $discrepancies->firstItem() }}–{{ $discrepancies->lastItem() }} dari {{ $discrepancies->total() }}</span>
                {{ $discrepancies->links() }}
            </div>
        @endif
    </x-dashboard.panel>
@endsection
