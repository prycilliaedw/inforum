<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Dashboards\DashboardDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request, DashboardDataService $dashboard): View
    {
        $announcementQuery = $dashboard->studentAnnouncementsFor($request->user());
        $normalizeTitle = static function (string $title): string {
            $title = preg_replace('/^(?:informasi|pengumuman)\s+/iu', '', trim($title)) ?? $title;

            return mb_strtolower(trim($title));
        };
        $announcementTitles = (clone $announcementQuery)
            ->pluck('announcement.title')
            ->map($normalizeTitle)
            ->filter()
            ->unique()
            ->values();
        $focusId = $request->integer('focus');
        if ($focusId > 0) {
            $announcementQuery->where('announcement.id', $focusId);
        }

        $announcements = $announcementQuery
            ->leftJoin('announcement_reads as read', function ($join) use ($request): void {
                $join->on('read.announcement_id', '=', 'announcement.id')
                    ->where('read.user_id', '=', $request->user()->id);
            })
            ->addSelect('read.read_at')
            ->orderByDesc('announcement.published_at')
            ->paginate(15)
            ->withQueryString();
        $supervisionNotifications = DB::table('notifications')
            ->where('user_id', $request->user()->id)
            ->where('type', 'supervision')
            ->get(['id', 'title']);
        $duplicateNotificationIds = $supervisionNotifications
            ->filter(fn (object $notification): bool => $announcementTitles->contains($normalizeTitle($notification->title)))
            ->pluck('id')
            ->values();
        $notificationsQuery = DB::table('notifications')
            ->where('user_id', $request->user()->id)
            ->where('type', '!=', 'announcement');
        if ($duplicateNotificationIds->isNotEmpty()) {
            $notificationsQuery->whereNotIn('id', $duplicateNotificationIds);
        }
        $notifications = $notificationsQuery
            ->orderByDesc('created_at')
            ->paginate(15, ['id', 'type', 'title', 'message', 'read_at', 'created_at'], 'activity_page')
            ->withQueryString();

        return view('student.announcements.index', array_merge(
            $dashboard->pageShell($request->user(), 'Pengumuman', 'Informasi terbaru untuk Anda dari program studi.'),
            [
                'announcements' => $announcements,
                'notifications' => $notifications,
                'focusNotificationId' => $request->integer('notification'),
            ]
        ));
    }

    public function markRead(int $announcement, Request $request, DashboardDataService $dashboard): RedirectResponse
    {
        $visible = $dashboard->studentAnnouncementsFor($request->user())
            ->where('announcement.id', $announcement)
            ->exists();
        abort_unless($visible, 404);

        DB::table('announcement_reads')->upsert([[
            'announcement_id' => $announcement,
            'user_id' => $request->user()->id,
            'read_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['announcement_id', 'user_id'], ['read_at', 'updated_at']);

        DB::table('notifications')
            ->where('user_id', $request->user()->id)
            ->where('type', 'announcement')
            ->where('title', 'Pengumuman #'.$announcement)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        return redirect()->route('student.announcements.index')->with('status', 'Pengumuman ditandai sudah dibaca.');
    }
}
