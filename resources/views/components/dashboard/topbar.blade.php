<div class="account-controls">
    <details class="account-menu">
        <summary class="account-menu-label">
            Notifikasi
            @if ($unreadNotifications > 0)
                <span class="notification-count">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
            @endif
        </summary>
        <div class="account-menu-panel notification-panel">
            <div class="notification-panel-heading">
                <strong>Notifikasi terbaru</strong>
                @if ($unreadNotifications > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button class="notification-mark-all" type="submit">Tandai semua dibaca</button>
                    </form>
                @endif
            </div>
            @forelse ($notifications as $notification)
                @if ($notification->type === 'announcement' || auth()->user()->role?->name === 'student')
                    @php($notificationData = json_decode($notification->data ?? '{}', true) ?: [])
                    @php($announcementUrl = $notification->type === 'announcement'
                        ? route('student.announcements.index', isset($notificationData['announcement_id']) ? ['focus' => $notificationData['announcement_id']] : [])
                        : route('student.announcements.index'))
                    @if ($notification->read_at)
                        <a class="notification-open notification-item notification-item--read" href="{{ $announcementUrl }}">
                            <strong>{{ $notification->title }}</strong>
                            <span class="notification-message">{{ \Illuminate\Support\Str::limit(str_replace('Admin Prodi', 'Administrasi Prodi', $notification->message), 100) }}</span>
                            <time>{{ \Illuminate\Support\Carbon::parse($notification->created_at)->format('d/m/Y H:i') }}</time>
                            <span class="notification-open-label">Buka halaman Pengumuman</span>
                        </a>
                    @else
                        <form class="notification-open-form" method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            <button class="notification-open notification-item notification-item--unread" type="submit">
                                <strong>{{ $notification->title }}</strong>
                                <span class="notification-message">{{ \Illuminate\Support\Str::limit(str_replace('Admin Prodi', 'Administrasi Prodi', $notification->message), 100) }}</span>
                                <time>{{ \Illuminate\Support\Carbon::parse($notification->created_at)->format('d/m/Y H:i') }}</time>
                                <span class="notification-open-label">Buka halaman Pengumuman</span>
                            </button>
                        </form>
                    @endif
                @else
                    <article class="notification-item {{ $notification->read_at ? 'notification-item--read' : 'notification-item--unread' }}">
                        <strong>{{ $notification->title }}</strong>
                        <p>{{ \Illuminate\Support\Str::limit(str_replace('Admin Prodi', 'Administrasi Prodi', $notification->message), 100) }}</p>
                        <time>{{ \Illuminate\Support\Carbon::parse($notification->created_at)->format('d/m/Y H:i') }}</time>
                        @if ($notification->read_at)
                            <span class="notification-read-status">Sudah dibaca</span>
                        @else
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button class="notification-mark-read" type="submit">Tandai dibaca</button>
                            </form>
                        @endif
                    </article>
                @endif
            @empty
                <p class="notification-empty">Belum ada notifikasi.</p>
            @endforelse
        </div>
    </details>

    <details class="account-menu logout-menu">
        <summary class="account-menu-label">Keluar</summary>
        <div class="account-menu-panel logout-confirmation">
            <strong>Yakin ingin keluar?</strong>
            <p>Sesi akun Anda akan diakhiri.</p>
            <div class="logout-confirmation-actions">
                <button class="logout-cancel" type="button" onclick="this.closest('details').open = false">Batal</button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="logout-button logout-button-primary" type="submit">Keluar</button>
                </form>
            </div>
        </div>
    </details>
</div>
