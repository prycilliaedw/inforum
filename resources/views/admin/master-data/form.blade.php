@extends('layouts.dashboard')

@section('content')
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <strong>Periksa kembali data yang dimasukkan.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-dashboard.panel :title="$record ? 'Edit '.$catalog['singular'] : 'Tambah '.$catalog['singular']"
        :description="$catalog['description']">
        <form method="POST" action="{{ $record
            ? route('admin.master-data.update', [$catalog['slug'], $record->id])
            : route('admin.master-data.store', $catalog['slug']) }}">
            @csrf
            @if ($record)
                @method('PUT')
            @endif

            <div class="form-grid">
                @foreach ($catalog['fields'] as $name => $field)
                    <div class="field {{ $field['type'] === 'textarea' ? 'field--full' : '' }}">
                        <label for="{{ $name }}">{{ $field['label'] }}</label>
                        @php($value = old($name, $record?->{$name} ?? (str_ends_with($name, 'active') ? 1 : '')))

                        @if ($field['type'] === 'select')
                            <select id="{{ $name }}" name="{{ $name }}" required>
                                <option value="">Pilih {{ strtolower($field['label']) }}</option>
                                @foreach ($options[$name] as $option)
                                    <option value="{{ $option->id }}" @selected((string) $value === (string) $option->id)>
                                        {{ $option->name }}
                                    </option>
                                @endforeach
                            </select>
                        @elseif ($field['type'] === 'boolean')
                            <select id="{{ $name }}" name="{{ $name }}" required>
                                <option value="1" @selected((string) $value === '1')>Aktif</option>
                                <option value="0" @selected((string) $value === '0')>Nonaktif</option>
                            </select>
                        @elseif ($field['type'] === 'textarea')
                            <textarea id="{{ $name }}" name="{{ $name }}" maxlength="2000">{{ $value }}</textarea>
                        @else
                            <input id="{{ $name }}" type="{{ $field['type'] }}" name="{{ $name }}" value="{{ $value }}"
                                @if ($field['type'] === 'number') step="1" @endif required>
                        @endif
                        @error($name)<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                @endforeach
            </div>

            <div class="form-actions">
                <button class="button button--primary" type="submit">Simpan</button>
                <a class="button" href="{{ route('admin.master-data.index', $catalog['slug']) }}">Batal</a>
            </div>
        </form>
    </x-dashboard.panel>
@endsection
