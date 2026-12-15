@props(['status'])

@php
    $normalizedStatus = strtolower((string) $status);
    $statusClass = match ($normalizedStatus) {
        'active', 'approved', 'completed', 'complete', 'published', 'resolved', 'confirmed', 'student_confirmed', 'registered', 'reserved' => 'positive',
        'pending', 'submitted', 'pending_student_response', 'in_review', 'open' => 'waiting',
        'rejected', 'incomplete', 'cancelled', 'canceled', 'failed', 'discrepancy_reported' => 'negative',
        'inactive', 'draft' => 'neutral',
        'scheduled' => 'info',
        default => '',
    };
    $statusLabel = match ($normalizedStatus) {
        'active' => 'Aktif',
        'approved' => 'Disetujui',
        'completed' => 'Selesai',
        'complete' => 'Lengkap',
        'published' => 'Terbit',
        'resolved' => 'Tuntas',
        'confirmed' => 'Dikonfirmasi',
        'student_confirmed' => 'Dikonfirmasi mahasiswa',
        'pending' => 'Menunggu',
        'submitted' => 'Diajukan',
        'registered' => 'Terdaftar',
        'scheduled' => 'Terjadwal',
        'draft' => 'Draf',
        'pending_student_response' => 'Menunggu respons mahasiswa',
        'in_review' => 'Sedang diperiksa',
        'open' => 'Belum ditangani',
        'rejected' => 'Ditolak',
        'incomplete' => 'Belum lengkap',
        'cancelled', 'canceled' => 'Dibatalkan',
        'failed' => 'Gagal',
        'inactive' => 'Nonaktif',
        'reserved' => 'Ruangan dipesan',
        'discrepancy_reported' => 'Ada perbedaan',
        default => ucfirst(str_replace('_', ' ', (string) $status)),
    };
@endphp

<span class="status-badge {{ $statusClass !== '' ? 'status-badge--'.$statusClass : '' }}">{{ $statusLabel }}</span>
