@extends('layouts.dashboard')

@section('content')
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif
    <x-dashboard.panel title="Ajukan layanan akademik" description="Pilih jenis layanan dan jelaskan keperluan Anda.">
        @if ($serviceTypes->isEmpty())
            <x-dashboard.empty-state title="Layanan belum tersedia" message="Belum ada jenis layanan aktif. Hubungi Administrasi Prodi." />
        @else
            <form method="POST" action="{{ route('student.service-requests.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="service_type_id">Jenis layanan</label>
                        <select id="service_type_id" name="service_type_id" required>
                            <option value="">Pilih layanan</option>
                            @foreach ($serviceTypes as $type)
                                <option value="{{ $type->id }}" @selected((string) old('service_type_id') === (string) $type->id)>{{ $type->name }}</option>
                            @endforeach
                        </select>
                        @error('service_type_id')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field field--full">
                        <label for="purpose">Tujuan dan keterangan</label>
                        <textarea id="purpose" name="purpose" maxlength="5000" required>{{ old('purpose') }}</textarea>
                        @error('purpose')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="form-actions">
                    <button class="button button--primary" type="submit">Kirim permintaan</button>
                    <a class="button" href="{{ route('student.service-requests.index') }}">Batal</a>
                </div>
            </form>
        @endif
    </x-dashboard.panel>
@endsection
