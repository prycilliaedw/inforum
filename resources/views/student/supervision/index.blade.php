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
        <x-dashboard.panel title="Catatan proyek Anda" description="Riwayat bimbingan untuk proyek yang Anda ikuti.">
            @if ($records->isEmpty())
                <x-dashboard.empty-state title="Belum ada catatan bimbingan" message="Catatan bimbingan proyek Anda akan muncul di sini." />
            @else
                <div class="item-list">
                    @foreach ($records as $record)
                        <article class="item-row">
                            <div>
                                <strong>{{ $record->project_title }}</strong>
                                <p>{{ $record->lecturer_name }} · {{ \Illuminate\Support\Carbon::parse($record->supervised_at)->format('d/m/Y H:i') }}</p>
                                <p>{{ $record->notes }}</p>
                            </div>
                            <x-dashboard.status-badge :status="$record->status" />
                        </article>
                    @endforeach
                </div>
                <div class="pagination">
                    <span>Menampilkan {{ $records->firstItem() }}–{{ $records->lastItem() }} dari {{ $records->total() }}</span>
                    {{ $records->links() }}
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Tanggapan atas catatan terbaru" description="Periksa catatan dosen, lalu pilih tanggapan Anda.">
            @forelse ($validations as $validation)
                <article class="item-row">
                    <div style="width: 100%">
                        <strong>Catatan ke-{{ $validation->version_number }} · <x-dashboard.status-badge :status="$validation->status" /></strong>
                        <p>{{ $validation->notes }}</p>
                        @if ($validation->responded_by)
                            <p>Sudah direspons oleh {{ $validation->respondent_name ?? 'anggota proyek' }}.</p>
                        @else
                            <form method="POST" action="{{ route('student.supervision.respond', $validation->id) }}">
                                @csrf
                                <div class="field">
                                    <label for="response-{{ $validation->id }}">Respons</label>
                                    <select id="response-{{ $validation->id }}" name="response_status" required>
                                        <option value="confirmed">Sesuai</option>
                                    <option value="discrepancy_reported">Ada bagian yang perlu diperbaiki</option>
                                    </select>
                                </div>
                                <div class="field" style="margin-top: 8px">
                                    <label for="response-notes-{{ $validation->id }}">Jelaskan bagian yang perlu diperbaiki</label>
                                    <textarea id="response-notes-{{ $validation->id }}" name="notes" maxlength="5000"></textarea>
                                </div>
                                <div class="form-actions"><button class="button button--primary" type="submit">Kirim respons</button></div>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <x-dashboard.empty-state title="Tidak ada catatan terbaru" message="Catatan dosen untuk proyek Anda akan muncul di sini." />
            @endforelse
        </x-dashboard.panel>
    </div>
@endsection
