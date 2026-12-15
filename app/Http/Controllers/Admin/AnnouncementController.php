<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request, DashboardDataService $dashboard): View
    {
        $announcements = DB::table('announcements as announcement')
            ->leftJoin('announcement_categories as category', 'category.id', '=', 'announcement.announcement_category_id')
            ->select(
                'announcement.id',
                'announcement.title',
                'announcement.status',
                'announcement.published_at',
                'announcement.expires_at',
                'category.name as category_name'
            )
            ->orderByDesc('announcement.created_at')
            ->paginate(15)
            ->withQueryString();
        $targetsByAnnouncement = DB::table('announcement_targets as target')
            ->leftJoin('cohorts as cohort', 'cohort.id', '=', 'target.cohort_id')
            ->leftJoin('class_sections as section', 'section.id', '=', 'target.class_section_id')
            ->leftJoin('practical_groups as practical_group', 'practical_group.id', '=', 'target.practical_group_id')
            ->leftJoin('project_assignments as project', 'project.id', '=', 'target.project_assignment_id')
            ->leftJoin('users as student', 'student.id', '=', 'target.student_id')
            ->whereIn('target.announcement_id', $announcements->getCollection()->pluck('id'))
            ->get([
                'target.announcement_id',
                'target.target_type',
                'cohort.name as cohort_name',
                'section.name as section_name',
                'practical_group.name as practical_group_name',
                'project.title as project_title',
                'student.name as student_name',
            ])
            ->groupBy('announcement_id');
        $announcements->getCollection()->each(function (object $announcement) use ($targetsByAnnouncement): void {
            $announcement->target_summary = ($targetsByAnnouncement->get($announcement->id, collect()))
                ->map(function (object $target): string {
                    if ($target->target_type === 'all_students') {
                        return 'Semua mahasiswa';
                    }
                    $targetName = $target->cohort_name
                        ?? $target->section_name
                        ?? $target->practical_group_name
                        ?? $target->project_title
                        ?? $target->student_name;

                    $targetLabel = match ($target->target_type) {
                        'cohort' => 'Angkatan',
                        'class_section' => 'Kelas',
                        'practical_group' => 'Kelompok praktikum',
                        'project_assignment' => 'Kelompok proyek',
                        'student' => 'Mahasiswa',
                        default => 'Penerima',
                    };

                    return $targetLabel.($targetName ? ': '.$targetName : '');
                })
                ->join(', ');
        });

        return view('admin.announcements.index', array_merge(
            $dashboard->pageShell($request->user(), 'Pengumuman', 'Tulis informasi dan tentukan mahasiswa yang menerimanya.'),
            [
                'announcements' => $announcements,
                'categories' => DB::table('announcement_categories')->orderBy('name')->get(['id', 'name']),
                'targets' => $this->targetOptions(),
            ]
        ));
    }

    private function isCurrentlyPublished(object $announcement): bool
    {
        return $announcement->status === 'published'
            && $announcement->published_at !== null
            && Carbon::parse($announcement->published_at)->lte(now())
            && ($announcement->expires_at === null || Carbon::parse($announcement->expires_at)->gte(now()));
    }

    public function store(Request $request): RedirectResponse
    {
        $targetOptions = $this->targetOptions();
        $data = $request->validate([
            'announcement_category_id' => ['nullable', 'integer', 'exists:announcement_categories,id'],
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:50000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'expires_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'target' => ['required', Rule::in($targetOptions->pluck('value')->all())],
        ]);
        if (($data['expires_at'] ?? null) && $data['status'] === 'published' && Carbon::parse($data['expires_at'])->isPast()) {
            throw ValidationException::withMessages(['expires_at' => 'Waktu kedaluwarsa harus berada di masa depan.']);
        }
        $data['expires_at'] = isset($data['expires_at']) ? Carbon::parse($data['expires_at'])->toDateTimeString() : null;

        /** @var User $admin */
        $admin = $request->user();
        $announcementId = DB::transaction(function () use ($data, $admin): int {
            $target = $this->targetValues($data['target']);
            $announcementId = DB::table('announcements')->insertGetId([
                'announcement_category_id' => $data['announcement_category_id'] ?? null,
                'created_by' => $admin->id,
                'title' => $data['title'],
                'body' => $data['body'],
                'status' => $data['status'],
                'published_at' => $data['status'] === 'published' ? now() : null,
                'expires_at' => $data['expires_at'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('announcement_targets')->insert(array_merge($target, [
                'announcement_id' => $announcementId,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
            if ($data['status'] === 'published') {
                $this->notifyTarget($announcementId, $target, $data['title'], $data['body']);
            }
            $this->logActivity($admin, 'created', "Created announcement {$announcementId}.");

            return $announcementId;
        });

        return redirect()->route('admin.announcements.index')->with('status', "Pengumuman #{$announcementId} berhasil dibuat.");
    }

    public function addTarget(int $announcement, Request $request): RedirectResponse
    {
        $targetOptions = $this->targetOptions();
        $data = $request->validate([
            'target' => ['required', Rule::in($targetOptions->pluck('value')->all())],
        ]);
        DB::transaction(function () use ($announcement, $request, $data): void {
            $item = DB::table('announcements')->where('id', $announcement)->lockForUpdate()->firstOrFail();
            $target = $this->targetValues($data['target']);
            $query = DB::table('announcement_targets')->where('announcement_id', $item->id)->where('target_type', $target['target_type']);
            foreach (['cohort_id', 'class_section_id', 'practical_group_id', 'project_assignment_id', 'student_id'] as $column) {
                $target[$column] === null ? $query->whereNull($column) : $query->where($column, $target[$column]);
            }
            if ($query->exists()) {
                throw ValidationException::withMessages(['target' => 'Audiens ini sudah ditambahkan ke pengumuman.']);
            }
            DB::table('announcement_targets')->insert(array_merge($target, [
                'announcement_id' => $item->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
            if ($this->isCurrentlyPublished($item)) {
                $this->notifyTarget((int) $item->id, $target, $item->title, $item->body);
            }
            $this->logActivity($request->user(), 'target_added', "Added audience to announcement {$item->id}.");
        });

        return redirect()->route('admin.announcements.index')->with('status', 'Audiens berhasil ditambahkan.');
    }

    public function updateStatus(int $announcement, Request $request): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['draft', 'published'])]]);
        DB::transaction(function () use ($announcement, $request, $data): void {
            $item = DB::table('announcements')->where('id', $announcement)->lockForUpdate()->firstOrFail();
            if ($data['status'] === 'published' && $item->expires_at !== null && Carbon::parse($item->expires_at)->isPast()) {
                throw ValidationException::withMessages(['status' => 'Pengumuman yang sudah kedaluwarsa tidak dapat diterbitkan kembali.']);
            }
            DB::table('announcements')->where('id', $item->id)->update([
                'status' => $data['status'],
                'published_at' => $data['status'] === 'published' ? ($item->published_at ?? now()) : null,
                'updated_at' => now(),
            ]);
            if ($data['status'] === 'published' && $item->status !== 'published') {
                $targets = DB::table('announcement_targets')->where('announcement_id', $item->id)->get();
                $publishedItem = (object) [
                    'status' => 'published',
                    'published_at' => $item->published_at ?? now(),
                    'expires_at' => $item->expires_at,
                ];
                if ($this->isCurrentlyPublished($publishedItem)) {
                    foreach ($targets as $target) {
                        $this->notifyTarget((int) $item->id, (array) $target, $item->title, $item->body);
                    }
                }
            }
            $this->logActivity($request->user(), 'status_updated', "Updated announcement {$item->id} to {$data['status']}.");
        });

        return redirect()->route('admin.announcements.index')->with('status', 'Status pengumuman berhasil diperbarui.');
    }

    private function targetOptions(): Collection
    {
        $options = collect([['value' => 'all_students', 'label' => 'Semua mahasiswa']]);
        foreach (DB::table('cohorts')->orderBy('year')->get(['id', 'name']) as $row) {
            $options->push(['value' => 'cohort:'.$row->id, 'label' => 'Angkatan | '.$row->name]);
        }
        foreach (DB::table('class_sections as section')->join('cohorts as cohort', 'cohort.id', '=', 'section.cohort_id')->orderBy('cohort.year')->get(['section.id', 'section.name', 'cohort.name as cohort_name']) as $row) {
            $options->push(['value' => 'class_section:'.$row->id, 'label' => 'Kelas | '.$row->cohort_name.' | '.$row->name]);
        }
        foreach (DB::table('practical_groups as practical_group')->join('cohorts as cohort', 'cohort.id', '=', 'practical_group.cohort_id')->orderBy('cohort.year')->get(['practical_group.id', 'practical_group.name', 'cohort.name as cohort_name']) as $row) {
            $options->push(['value' => 'practical_group:'.$row->id, 'label' => 'Kelompok praktikum | '.$row->cohort_name.' | '.$row->name]);
        }
        foreach (DB::table('project_assignments')->where('status', 'active')->orderBy('title')->get(['id', 'title']) as $row) {
            $options->push(['value' => 'project_assignment:'.$row->id, 'label' => 'Proyek | '.$row->title]);
        }
        foreach (DB::table('users as user')->join('roles as role', 'role.id', '=', 'user.role_id')->where('role.name', 'student')->where('user.is_active', true)->orderBy('user.name')->get(['user.id', 'user.name', 'user.username']) as $row) {
            $options->push(['value' => 'student:'.$row->id, 'label' => 'Mahasiswa | '.$row->name.' | '.$row->username]);
        }

        return $options;
    }

    private function targetValues(string $target): array
    {
        if ($target === 'all_students') {
            return [
                'target_type' => 'all_students',
                'cohort_id' => null,
                'class_section_id' => null,
                'practical_group_id' => null,
                'project_assignment_id' => null,
                'student_id' => null,
            ];
        }
        [$type, $id] = explode(':', $target, 2);
        $columns = [
            'cohort' => 'cohort_id',
            'class_section' => 'class_section_id',
            'practical_group' => 'practical_group_id',
            'project_assignment' => 'project_assignment_id',
            'student' => 'student_id',
        ];
        abort_unless(isset($columns[$type]) && ctype_digit($id), 422);
        $column = $columns[$type];
        $existence = match ($type) {
            'student' => DB::table('users as user')->join('roles as role', 'role.id', '=', 'user.role_id')
                ->where('user.id', (int) $id)->where('role.name', 'student')->where('user.is_active', true)->exists(),
            default => DB::table(match ($type) {
                'cohort' => 'cohorts',
                'class_section' => 'class_sections',
                'practical_group' => 'practical_groups',
                'project_assignment' => 'project_assignments',
            })->where('id', (int) $id)->exists(),
        };
        abort_unless($existence, 404);

        return [
            'target_type' => $type,
            'cohort_id' => $column === 'cohort_id' ? (int) $id : null,
            'class_section_id' => $column === 'class_section_id' ? (int) $id : null,
            'practical_group_id' => $column === 'practical_group_id' ? (int) $id : null,
            'project_assignment_id' => $column === 'project_assignment_id' ? (int) $id : null,
            'student_id' => $column === 'student_id' ? (int) $id : null,
        ];
    }

    private function notifyTarget(int $announcementId, array $target, string $title, string $body): void
    {
        $recipientIds = $this->recipientIds($target);
        $now = now();
        foreach ($recipientIds as $userId) {
            $notificationTitle = 'Pengumuman #'.$announcementId;
            $alreadyNotified = DB::table('notifications')
                ->where('user_id', $userId)
                ->where('type', 'announcement')
                ->where('title', $notificationTitle)
                ->exists();
            if (! $alreadyNotified) {
                DB::table('notifications')->insert([
                    'user_id' => $userId,
                    'type' => 'announcement',
                    'title' => $notificationTitle,
                    'message' => $title.': '.\Illuminate\Support\Str::limit(strip_tags($body), 180),
                    'data' => json_encode(['announcement_id' => $announcementId]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    private function recipientIds(array $target): Collection
    {
        $students = DB::table('users as user')
            ->join('roles as role', 'role.id', '=', 'user.role_id')
            ->where('role.name', 'student')
            ->where('user.is_active', true);
        $targetType = $target['target_type'];

        return match ($targetType) {
            'all_students' => $students->pluck('user.id'),
            'student' => $students->where('user.id', $target['student_id'])->pluck('user.id'),
            'cohort', 'class_section', 'practical_group' => $students
                ->join('student_academic_records as record', 'record.student_id', '=', 'user.id')
                ->where('record.status', 'active')
                ->when($targetType === 'cohort', fn (Builder $query) => $query->where('record.cohort_id', $target['cohort_id']))
                ->when($targetType === 'class_section', fn (Builder $query) => $query->where('record.class_section_id', $target['class_section_id']))
                ->when($targetType === 'practical_group', fn (Builder $query) => $query->where('record.practical_group_id', $target['practical_group_id']))
                ->distinct()
                ->pluck('user.id'),
            'project_assignment' => $students
                ->join('project_assignment_members as member', 'member.student_id', '=', 'user.id')
                ->where('member.project_assignment_id', $target['project_assignment_id'])
                ->distinct()
                ->pluck('user.id'),
        };
    }

    private function logActivity(User $user, string $action, string $description): void
    {
        DB::table('activity_logs')->insert([
            'user_id' => $user->id,
            'action' => $action,
            'module' => 'announcements',
            'description' => $description,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
