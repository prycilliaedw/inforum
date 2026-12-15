@extends('layouts.dashboard')

@section('content')
    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    <x-dashboard.panel title="Pengumuman untuk Anda">
        @if ($announcements->isEmpty())
            <x-dashboard.empty-state title="Belum ada pengumuman" message="Pengumuman yang sesuai dengan akun Anda akan tampil di sini." />
        @else
            @foreach ($announcements as $item)
                <article class="detail-section">
                    <div class="toolbar">
                        <div>
                            <strong>{{ $item->title }}</strong>
                            <p class="text-small">{{ $item->category_name ?: 'Akademik' }} | {{ \Illuminate\Support\Carbon::parse($item->published_at)->format('d/m/Y H:i') }}</p>
                        </div>
                        @if ($item->read_at)
                            <span class="text-small">Sudah dibaca</span>
                        @else
                            <form method="POST" action="{{ route('student.announcements.read', $item->id) }}">
                                @csrf
                                <button class="button button--small" type="submit">Tandai dibaca</button>
                            </form>
                        @endif
                    </div>
                    <div class="text-small">{!! nl2br(e($item->body)) !!}</div>
                </article>
            @endforeach
            <div class="pagination">
                <span>Menampilkan {{ $announcements->firstItem() }}–{{ $announcements->lastItem() }} dari {{ $announcements->total() }}</span>
                {{ $announcements->links() }}
            </div>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Aktivitas dan notifikasi">
        @if ($notifications->isEmpty())
            <x-dashboard.empty-state title="Belum ada aktivitas" message="Pembaruan layanan untuk akun Anda akan tampil di sini." />
        @else
            @foreach ($notifications as $item)
                <article id="notification-{{ $item->id }}" class="detail-section {{ $focusNotificationId === (int) $item->id ? 'notification-focus' : '' }}">
                    <div class="toolbar">
                        <div>
                            <strong>{{ $item->title }}</strong>
                            <p class="text-small">{{ \Illuminate\Support\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}</p>
                        </div>
                        @if ($item->read_at)
                            <span class="text-small">Sudah dibaca</span>
                        @else
                            <form method="POST" action="{{ route('notifications.read', $item->id) }}">
                                @csrf
                                <button class="button button--small" type="submit">Tandai dibaca</button>
                            </form>
                        @endif
                    </div>
                    <p class="text-small">{{ $item->message }}</p>
                    @if ($item->type === 'exam_registration')
                        <a class="dashboard-link" href="{{ route('student.exams.index') }}">Lihat registrasi ujian</a>
                    @elseif ($item->type === 'service_request')
                        <a class="dashboard-link" href="{{ route('student.service-requests.index') }}">Lihat layanan saya</a>
                    @elseif ($item->type === 'queue_request')
                        <a class="dashboard-link" href="{{ route('student.queues.index') }}">Lihat antrean</a>
                    @elseif ($item->type === 'supervision_response')
                        <a class="dashboard-link" href="{{ route('student.supervision.index') }}">Lihat bimbingan</a>
                    @endif
                </article>
            @endforeach
            <div class="pagination">
                <span>Menampilkan {{ $notifications->firstItem() }}–{{ $notifications->lastItem() }} dari {{ $notifications->total() }}</span>
                {{ $notifications->links() }}
            </div>
        @endif
    </x-dashboard.panel>
@endsection
