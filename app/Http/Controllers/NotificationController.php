<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function markRead(int $notification, Request $request, DashboardDataService $dashboard): RedirectResponse
    {
        $userId = (int) $request->user()->id;
        $item = DB::table('notifications')
            ->where('id', $notification)
            ->where('user_id', $userId)
            ->first(['id', 'type', 'title', 'data']);

        abort_if($item === null, 404);

        $now = now();
        DB::table('notifications')
            ->where('id', $item->id)
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => $now, 'updated_at' => $now]);

        $announcementId = $this->markLinkedAnnouncementRead($userId, $item, $now);

        if ($item->type === 'announcement') {
            return redirect()->route(
                'student.announcements.index',
                $announcementId === null ? [] : ['focus' => $announcementId]
            );
        }

        if ($request->user()->role?->name === 'student' && $item->type === 'supervision') {
            $matchingAnnouncement = $this->matchingAnnouncement($dashboard, $request->user(), $item->title);
            if ($matchingAnnouncement !== null) {
                return redirect()->route('student.announcements.index', ['focus' => $matchingAnnouncement->id]);
            }

            $announcementPage = route('student.announcements.index', ['notification' => $item->id]);

            return redirect()->to($announcementPage.'#notification-'.$item->id);
        }

        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $userId = (int) $request->user()->id;
        $now = now();
        $unread = DB::table('notifications')
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->get(['id', 'type', 'data']);

        foreach ($unread as $item) {
            $this->markLinkedAnnouncementRead($userId, $item, $now);
        }

        DB::table('notifications')
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => $now, 'updated_at' => $now]);

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }

    private function markLinkedAnnouncementRead(int $userId, object $notification, mixed $readAt): ?int
    {
        if ($notification->type !== 'announcement' || ! is_string($notification->data)) {
            return null;
        }

        $data = json_decode($notification->data, true);
        $announcementId = $data['announcement_id'] ?? null;
        if (! is_int($announcementId) && ! (is_string($announcementId) && ctype_digit($announcementId))) {
            return null;
        }

        $announcementId = (int) $announcementId;
        if (! DB::table('announcements')->where('id', $announcementId)->exists()) {
            return null;
        }

        DB::table('announcement_reads')->upsert([[
            'announcement_id' => $announcementId,
            'user_id' => $userId,
            'read_at' => $readAt,
            'created_at' => $readAt,
            'updated_at' => $readAt,
        ]], ['announcement_id', 'user_id'], ['read_at', 'updated_at']);

        return $announcementId;
    }

    private function matchingAnnouncement(DashboardDataService $dashboard, User $student, string $notificationTitle): ?object
    {
        $titleKey = $this->normalizeTitle($notificationTitle);

        return $dashboard->studentAnnouncementsFor($student)
            ->get(['announcement.id', 'announcement.title'])
            ->first(fn (object $announcement): bool => $this->normalizeTitle($announcement->title) === $titleKey);
    }

    private function normalizeTitle(string $title): string
    {
        $title = preg_replace('/^(?:informasi|pengumuman)\s+/iu', '', trim($title)) ?? $title;

        return mb_strtolower(trim($title));
    }
}
