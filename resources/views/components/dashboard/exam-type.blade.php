@props(['type'])

@php
    $label = match ($type) {
        'capstone_defense' => 'Sidang proyek akhir',
        'internship_defense' => 'Sidang kerja praktik',
        'proposal_seminar' => 'Seminar proposal',
        'result_seminar' => 'Seminar hasil',
        'thesis_defense' => 'Sidang skripsi',
        default => ucfirst(str_replace('_', ' ', (string) $type)),
    };
@endphp

{{ $label }}
