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

    <x-dashboard.panel title="Catatan bimbingan saya" description="Catatan bimbingan yang Anda tangani.">
        @if ($records->isEmpty())
            <x-dashboard.empty-state title="Belum ada catatan bimbingan" message="Catatan bimbingan untuk proyek Anda akan muncul di sini." />
        @else
            <div class="item-list">
                @foreach ($records as $record)
                    <article class="item-row">
                        <div style="width: 100%">
                            <strong>{{ $record->project_title }}</strong>
                            <p>Tanggal bimbingan: {{ \Illuminate\Support\Carbon::parse($record->supervised_at)->format('d/m/Y H:i') }} · <x-dashboard.status-badge :status="$record->status" /></p>
                            <p>{{ $record->notes }}</p>
                            <form method="POST" action="{{ route('lecturer.supervision.validations.store', $record->id) }}">
                                @csrf
                                <div class="field">
                                    <label for="notes-{{ $record->id }}">Catatan untuk mahasiswa</label>
                                    <textarea id="notes-{{ $record->id }}" name="notes" maxlength="5000" required>{{ old('notes') }}</textarea>
                                </div>
                                <div class="form-actions"><button class="button button--primary" type="submit">Kirim catatan</button></div>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="pagination">
                <span>Menampilkan {{ $records->firstItem() }}–{{ $records->lastItem() }} dari {{ $records->total() }}</span>
                {{ $records->links() }}
            </div>
        @endif
    </x-dashboard.panel>
@endsection
