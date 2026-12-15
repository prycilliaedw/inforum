@extends('layouts.dashboard')

@section('content')
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <x-dashboard.panel :title="$period ? 'Ubah semester' : 'Tambah semester'"
        description="Pastikan tanggal selesai tidak lebih awal dari tanggal mulai.">
        <form method="POST" action="{{ $period
            ? route('admin.academic-periods.update', $period->id)
            : route('admin.academic-periods.store') }}">
            @csrf
            @if ($period)
                @method('PUT')
            @endif
            <div class="form-grid">
                <div class="field">
                    <label for="name">Nama semester</label>
                    <input id="name" name="name" value="{{ old('name', $period->name ?? '') }}" maxlength="30" required>
                    @error('name')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="starts_on">Tanggal mulai</label>
                    <input id="starts_on" type="date" name="starts_on" value="{{ old('starts_on', $period->starts_on ?? '') }}" required>
                    @error('starts_on')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="ends_on">Tanggal selesai</label>
                    <input id="ends_on" type="date" name="ends_on" value="{{ old('ends_on', $period->ends_on ?? '') }}" required>
                    @error('ends_on')<span class="field-error">{{ $message }}</span>@enderror
                </div>
            </div>
            <div class="form-actions">
                <button class="button button--primary" type="submit">Simpan</button>
                <a class="button" href="{{ route('admin.academic-periods.index') }}">Batal</a>
            </div>
        </form>
    </x-dashboard.panel>
@endsection
