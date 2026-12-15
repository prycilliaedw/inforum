@extends('layouts.dashboard')

@section('content')
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <strong>Periksa kembali data jadwal.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <x-dashboard.panel :title="$type === 'class' ? 'Jadwal kelas berulang' : 'Jadwal praktikum berulang'"
        description="Pilih hari dan rentang tanggal untuk membuat jadwal berulang.">
        @if ($type === 'class')
            <form method="POST" action="{{ route('admin.schedules.store', 'class') }}">
        @else
            <form method="POST" action="{{ route('admin.schedules.store', 'practical') }}">
        @endif
            @csrf
            <div class="form-grid">
                @if ($type === 'class')
                    <div class="field field--full">
                        <label for="course_instructor_id">Mata kuliah dan dosen</label>
                        <select id="course_instructor_id" name="course_instructor_id" required>
                            <option value="">Pilih penugasan</option>
                            @foreach ($instructors as $instructor)
                                <option value="{{ $instructor->id }}" @selected((string) old('course_instructor_id') === (string) $instructor->id)>{{ $instructor->label }}</option>
                            @endforeach
                        </select>
                        @error('course_instructor_id')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field field--full">
                        <label for="class_committee_id">Kelas dan semester</label>
                        <select id="class_committee_id" name="class_committee_id" required>
                            <option value="">Pilih kelas</option>
                            @foreach ($committees as $committee)
                                <option value="{{ $committee->id }}" @selected((string) old('class_committee_id') === (string) $committee->id)>{{ $committee->label }}</option>
                            @endforeach
                        </select>
                        @error('class_committee_id')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                @else
                    <div class="field field--full">
                        <label for="practical_assistant_id">Praktikum dan asisten</label>
                        <select id="practical_assistant_id" name="practical_assistant_id" required>
                            <option value="">Pilih asisten</option>
                            @foreach ($practicalAssistants as $assistant)
                                <option value="{{ $assistant->id }}" @selected((string) old('practical_assistant_id') === (string) $assistant->id)>{{ $assistant->label }}</option>
                            @endforeach
                        </select>
                        @error('practical_assistant_id')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field field--full">
                        <label for="practical_group_assignment_id">Kelompok praktikum</label>
                        <select id="practical_group_assignment_id" name="practical_group_assignment_id" required>
                            <option value="">Pilih kelompok</option>
                            @foreach ($practicalGroups as $group)
                                <option value="{{ $group->id }}" @selected((string) old('practical_group_assignment_id') === (string) $group->id)>{{ $group->label }}</option>
                            @endforeach
                        </select>
                        @error('practical_group_assignment_id')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                @endif

                <div class="field">
                    <label for="session_type">Jenis sesi</label>
                    <select id="session_type" name="session_type" required>
                        @foreach (['regular' => 'Reguler', 'replacement' => 'Pengganti', 'additional' => 'Tambahan'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('session_type', 'regular') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="room_id">Ruangan (opsional)</label>
                    <select id="room_id" name="room_id">
                        <option value="">Belum ada reservasi</option>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" @selected((string) old('room_id') === (string) $room->id)>{{ $room->code }} · {{ $room->name }}</option>
                        @endforeach
                    </select>
                    @error('room_id')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="start_time">Waktu mulai</label>
                    <input id="start_time" type="time" name="start_time" value="{{ old('start_time', '09:00') }}" required>
                </div>
                <div class="field">
                    <label for="end_time">Waktu selesai</label>
                    <input id="end_time" type="time" name="end_time" value="{{ old('end_time', '11:00') }}" required>
                </div>
                <div class="field">
                    <label for="valid_from">Tanggal mulai</label>
                    <input id="valid_from" type="date" name="valid_from" value="{{ old('valid_from', max($period?->starts_on ?? now()->toDateString(), now()->toDateString())) }}" required>
                </div>
                <div class="field">
                    <label for="valid_until">Tanggal selesai</label>
                    <input id="valid_until" type="date" name="valid_until" value="{{ old('valid_until', $period?->ends_on ?? now()->addMonth()->toDateString()) }}" required>
                </div>
                <fieldset class="field field--full">
                    <legend>Pilih hari jadwal</legend>
                    <div class="form-grid">
                        @foreach ($weekdays as $day)
                            <label class="checkbox-field">
                                <input type="checkbox" name="days_of_week[]" value="{{ $day }}" @checked(in_array($day, old('days_of_week', ['monday']), true))>
                                {{ ['monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu', 'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu', 'sunday' => 'Minggu'][$day] ?? $day }}
                            </label>
                        @endforeach
                    </div>
                    @error('days_of_week')<span class="field-error">{{ $message }}</span>@enderror
                    @error('days_of_week.*')<span class="field-error">{{ $message }}</span>@enderror
                </fieldset>
                <div class="field field--full">
                    <label for="notes">Catatan sesi (opsional)</label>
                    <textarea id="notes" name="notes" maxlength="5000">{{ old('notes') }}</textarea>
                </div>
            </div>
            <div class="form-actions">
                <button class="button button--primary" type="submit">Buat jadwal</button>
                <a class="button" href="{{ route('admin.schedules.index') }}">Kembali</a>
            </div>
        </form>
    </x-dashboard.panel>
@endsection
