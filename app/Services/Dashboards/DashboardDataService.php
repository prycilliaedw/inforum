<?php

namespace App\Services\Dashboards;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardDataService
{
    public function pageShell(User $user, string $pageTitle, string $pageDescription): array
    {
        return array_merge($this->shellData($user, $this->activeAcademicPeriod()), [
            'pageTitle' => $pageTitle,
            'pageDescription' => $pageDescription,
        ]);
    }

    public function studentAnnouncementsFor(User $user): Builder
    {
        $period = $this->activeAcademicPeriod();

        return $this->studentAnnouncements($user, $this->studentAcademicRecord($user, $period));
    }

    public function superAdmin(User $user): array
    {
        $period = $this->activeAcademicPeriod();

        return array_merge($this->shellData($user, $period), [
            'pageTitle' => 'Dashboard',
            'pageDescription' => 'Ringkasan akun dan kegiatan terbaru.',
            'stats' => [
                $this->stat('Mahasiswa', $this->userCountForRole('student'), 'Semua akun mahasiswa', 'M'),
                $this->stat('Dosen', $this->userCountForRole('lecturer'), 'Semua akun dosen', 'D'),
                $this->stat('Akun aktif', DB::table('users')->where('is_active', true)->count(), 'Akun yang dapat masuk', 'A'),
                $this->stat('Periode aktif', DB::table('academic_periods')->where('is_active', true)->count(), 'Periode akademik aktif', 'P'),
            ],
            'recentUsers' => DB::table('users')
                ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
                ->select('users.name', 'users.username', 'users.is_active', 'users.created_at', 'roles.name as role_name', 'roles.label as role_label')
                ->orderByDesc('users.created_at')
                ->limit(6)
                ->get()
                ->map(function (object $account): object {
                    $account->role_label = Role::displayLabelFor($account->role_name, $account->role_label);

                    return $account;
                }),
            'recentActivity' => DB::table('activity_logs')
                ->leftJoin('users', 'users.id', '=', 'activity_logs.user_id')
                ->select('activity_logs.action', 'activity_logs.module', 'activity_logs.description', 'activity_logs.created_at', 'users.name as user_name')
                ->orderByDesc('activity_logs.created_at')
                ->limit(6)
                ->get(),
            'recentImports' => DB::table('import_batches')
                ->leftJoin('users', 'users.id', '=', 'import_batches.imported_by')
                ->select('import_batches.entity_type', 'import_batches.file_name', 'import_batches.total_rows', 'import_batches.successful_rows', 'import_batches.failed_rows', 'import_batches.status', 'import_batches.created_at', 'users.name as importer_name')
                ->orderByDesc('import_batches.created_at')
                ->limit(5)
                ->get(),
            'importSummary' => [
                'batches' => DB::table('import_batches')->count(),
                'failedRows' => DB::table('import_batches')->sum('failed_rows'),
                'errors' => DB::table('import_errors')->count(),
            ],
        ]);
    }

    public function admin(User $user): array
    {
        $period = $this->activeAcademicPeriod();
        $upcomingExams = $this->upcomingExamSchedules($period);

        return array_merge($this->shellData($user, $period), [
            'pageTitle' => 'Dashboard Administrasi Prodi',
            'pageDescription' => 'Ringkasan layanan akademik dan kegiatan program studi.',
            'stats' => [
                $this->stat('Mahasiswa', $this->userCountForRole('student'), 'Seluruh akun mahasiswa', 'M'),
                $this->stat('Dosen', $this->userCountForRole('lecturer'), 'Seluruh akun dosen', 'D'),
                $this->stat('Permintaan menunggu', DB::table('service_requests')->where('status', 'submitted')->count(), 'Menunggu tindak lanjut', 'L'),
                $this->stat('Ujian mendatang', (clone $upcomingExams)->count(), 'Berstatus terjadwal', 'U'),
                $this->stat('Bimbingan perlu diperiksa', DB::table('supervision_admin_reviews')->where('status', 'pending')->count(), 'Menunggu pemeriksaan', 'R'),
            ],
            'serviceRequests' => DB::table('service_requests as sr')
                ->join('users as student', 'student.id', '=', 'sr.student_id')
                ->join('service_types as st', 'st.id', '=', 'sr.service_type_id')
                ->select('sr.reference_number', 'sr.status', 'sr.created_at', 'student.name as student_name', 'st.name as service_name')
                ->orderByDesc('sr.created_at')
                ->limit(6)
                ->get(),
            'upcomingExams' => $upcomingExams
                ->orderBy('es.start_at')
                ->limit(6)
                ->get(),
            'recentReservations' => DB::table('room_reservations as rr')
                ->join('rooms as room', 'room.id', '=', 'rr.room_id')
                ->select('rr.status', 'rr.created_at', 'room.code as room_code', 'room.name as room_name')
                ->orderByDesc('rr.created_at')
                ->limit(5)
                ->get(),
            'pendingReviews' => DB::table('supervision_admin_reviews as review')
                ->join('supervision_validations as validation', 'validation.id', '=', 'review.supervision_validation_id')
                ->join('supervision_records as record', 'record.id', '=', 'validation.supervision_record_id')
                ->join('project_assignments as project', 'project.id', '=', 'record.project_assignment_id')
                ->join('users as lecturer', 'lecturer.id', '=', 'record.lecturer_id')
                ->where('review.status', 'pending')
                ->select('review.created_at', 'project.title as project_title', 'lecturer.name as lecturer_name', 'validation.version_number')
                ->orderBy('review.created_at')
                ->limit(5)
                ->get(),
            'recentAnnouncements' => $this->publishedAnnouncements()
                ->orderByDesc('announcement.published_at')
                ->limit(5)
                ->get(),
        ]);
    }

    public function lecturer(User $user): array
    {
        $period = $this->activeAcademicPeriod();
        $coursesQuery = $this->lecturerCourses($user, $period);
        $classesQuery = $this->lecturerClassSessions($user, $period);
        $practicalsQuery = $this->lecturerPracticalSessions($user, $period);
        $queueRequestsQuery = $this->lecturerQueueRequests($user);
        $projectsQuery = $this->lecturerProjects($user, $period);
        $assignments = $this->activeAssignments($user, $period);
        $assignmentCodes = $assignments->pluck('code')->all();
        $isKaprodi = in_array('kaprodi', $assignmentCodes, true);
        $isKepalaLab = in_array('kepala_lab', $assignmentCodes, true);

        return array_merge($this->shellData($user, $period), [
            'pageTitle' => 'Dashboard Dosen',
            'pageDescription' => 'Ringkasan mata kuliah, jadwal, dan bimbingan Anda.',
            'stats' => [
                $this->stat('Mata kuliah', $this->countDistinct($coursesQuery, 'offering.id'), 'Penugasan pada periode aktif', 'MK'),
                $this->stat('Sesi mengajar', $this->countDistinct((clone $classesQuery)->where('occurrence.start_at', '>=', now()), 'occurrence.id')
                    + $this->countDistinct((clone $practicalsQuery)->where('occurrence.start_at', '>=', now()), 'occurrence.id'), 'Sesi mendatang yang terjadwal', 'J'),
                $this->stat('Proyek dibimbing', $this->countDistinct($projectsQuery, 'project.id'), 'Proyek berstatus aktif', 'P'),
                $this->stat('Mahasiswa dalam antrean', (clone $queueRequestsQuery)->count(), 'Permintaan berstatus terdaftar', 'A'),
            ],
            'courses' => $coursesQuery->orderBy('course.code')->limit(6)->get(),
            'todayClasses' => $classesQuery
                ->whereDate('occurrence.start_at', now()->toDateString())
                ->orderBy('occurrence.start_at')
                ->limit(6)
                ->get(),
            'upcomingPracticals' => $practicalsQuery
                ->where('occurrence.start_at', '>=', now())
                ->orderBy('occurrence.start_at')
                ->limit(6)
                ->get(),
            'queueRequests' => $queueRequestsQuery
                ->select(
                    'request.id',
                    'request.status',
                    'request.request_type',
                    'request.created_at',
                    'session.title as session_title',
                    'student.name as student_name',
                    'project.title as project_title',
                    'allocation.queue_number'
                )
                ->orderByDesc('request.created_at')
                ->limit(5)
                ->get(),
            'supervisionRecords' => DB::table('supervision_records as record')
                ->join('project_assignments as project', 'project.id', '=', 'record.project_assignment_id')
                ->where('record.lecturer_id', $user->id)
                ->select('record.supervised_at', 'record.status', 'project.title as project_title')
                ->orderByDesc('record.supervised_at')
                ->limit(5)
                ->get(),
            'pendingValidations' => DB::table('supervision_validations as validation')
                ->join('supervision_records as record', 'record.id', '=', 'validation.supervision_record_id')
                ->join('project_assignments as project', 'project.id', '=', 'record.project_assignment_id')
                ->where('validation.lecturer_id', $user->id)
                ->where('validation.status', 'pending_student_response')
                ->select('validation.status', 'validation.version_number', 'validation.created_at', 'project.title as project_title')
                ->orderByDesc('validation.created_at')
                ->limit(5)
                ->get(),
            'assignments' => $assignments,
            'kaprodiOverview' => $isKaprodi ? [
                'students' => $this->userCountForRole('student'),
                'lecturers' => $this->userCountForRole('lecturer'),
                'performanceAvailable' => false,
            ] : null,
            'kepalaLabOverview' => $isKepalaLab ? [
                'message' => 'Penugasan pengguna tidak menunjuk ke ruang atau laboratorium tertentu, sehingga informasi lab spesifik tidak tersedia.',
            ] : null,
        ]);
    }

    public function student(User $user): array
    {
        $period = $this->activeAcademicPeriod();
        $record = $this->studentAcademicRecord($user, $period);
        $coursesQuery = $this->studentCourses($record);
        $classesQuery = $this->studentClassSessions($record);
        $practicalsQuery = $this->studentPracticalSessions($record);
        $projectsQuery = $this->studentProjects($user, $period);
        $project = (clone $projectsQuery)->orderByDesc('project.id')->first();
        $projectMembers = $project === null
            ? collect()
            : DB::table('project_assignment_members as member')
                ->join('users as student', 'student.id', '=', 'member.student_id')
                ->where('member.project_assignment_id', $project->id)
                ->select('student.name', 'member.member_role')
                ->orderBy('member.id')
                ->get();
        $assignmentCodes = $this->activeAssignments($user, $period)->pluck('code')->all();
        $isKomti = in_array('komti', $assignmentCodes, true);
        $isAsdos = in_array('asdos', $assignmentCodes, true);
        $committees = $isKomti ? $this->studentCommittees($user, $period)->get() : collect();
        $assistantOfferings = $isAsdos ? $this->studentAssistantOfferings($user, $period)->get() : collect();
        $announcementsQuery = $this->studentAnnouncements($user, $record);
        $unreadAnnouncementsQuery = (clone $announcementsQuery)
            ->whereNotExists(function (Builder $query) use ($user): void {
                $query->selectRaw('1')
                    ->from('announcement_reads as announcement_read')
                    ->whereColumn('announcement_read.announcement_id', 'announcement.id')
                    ->where('announcement_read.user_id', $user->id)
                    ->whereNotNull('announcement_read.read_at');
            });
        $unreadAnnouncements = $this->countDistinct($unreadAnnouncementsQuery, 'announcement.id');

        return array_merge($this->shellData($user, $period), [
            'pageTitle' => 'Dashboard Mahasiswa',
            'pageDescription' => 'Ringkasan jadwal, mata kuliah, dan layanan Anda.',
            'academicRecord' => $record,
            'stats' => [
                $this->stat('Mata kuliah', $this->countDistinct($coursesQuery, 'offering.id'), 'Pada periode akademik Anda', 'MK'),
                $this->stat('Jadwal kelas mendatang', $this->countDistinct((clone $classesQuery)->where('occurrence.start_at', '>=', now()), 'occurrence.id')
                    + $this->countDistinct((clone $practicalsQuery)->where('occurrence.start_at', '>=', now()), 'occurrence.id'), 'Sesi terjadwal', 'J'),
                $this->stat('Layanan diajukan', DB::table('service_requests')->where('student_id', $user->id)->where('status', 'submitted')->count(), 'Menunggu tindak lanjut', 'L'),
                $this->stat('Proyek aktif', $this->countDistinct($projectsQuery, 'project.id'), 'Keanggotaan proyek berstatus aktif', 'P'),
            ],
            'courses' => $coursesQuery->orderBy('course.code')->limit(6)->get(),
            'todayClasses' => $classesQuery
                ->whereDate('occurrence.start_at', now()->toDateString())
                ->orderBy('occurrence.start_at')
                ->limit(6)
                ->get(),
            'upcomingPracticals' => $practicalsQuery
                ->where('occurrence.start_at', '>=', now())
                ->orderBy('occurrence.start_at')
                ->limit(6)
                ->get(),
            'serviceRequests' => DB::table('service_requests as request')
                ->join('service_types as type', 'type.id', '=', 'request.service_type_id')
                ->where('request.student_id', $user->id)
                ->select('request.reference_number', 'request.status', 'request.created_at', 'type.name as service_name')
                ->orderByDesc('request.created_at')
                ->limit(5)
                ->get(),
            'project' => $project,
            'projectMembers' => $projectMembers,
            'queueRequests' => DB::table('queue_requests as request')
                ->join('queue_sessions as session', 'session.id', '=', 'request.queue_session_id')
                ->join('users as lecturer', 'lecturer.id', '=', 'session.lecturer_id')
                ->leftJoin('project_assignments as project', 'project.id', '=', 'request.project_assignment_id')
                ->leftJoin('queue_allocations as allocation', 'allocation.queue_request_id', '=', 'request.id')
                ->where(function (Builder $query) use ($user): void {
                    $query->where('request.student_id', $user->id)
                        ->orWhereExists(function (Builder $member) use ($user): void {
                            $member->selectRaw('1')->from('project_assignment_members as project_member')
                                ->whereColumn('project_member.project_assignment_id', 'request.project_assignment_id')
                                ->where('project_member.student_id', $user->id);
                        });
                })
                ->select('request.status', 'request.request_type', 'request.created_at', 'session.title as session_title', 'lecturer.name as lecturer_name', 'project.title as project_title', 'allocation.queue_number')
                ->orderByDesc('request.created_at')
                ->limit(5)
                ->get(),
            'supervisionRecords' => $this->studentSupervisionRecords($user)->limit(5)->get(),
            'examSchedules' => $this->studentExamSchedules($user, $period)->orderBy('schedule.start_at')->limit(5)->get(),
            'announcements' => $announcementsQuery->orderByDesc('announcement.published_at')->limit(5)->get(),
            'unreadAnnouncements' => $unreadAnnouncements,
            'komtiOverview' => $isKomti ? [
                'committees' => $committees,
                'schedules' => $this->studentCommitteeSessions($user, $period)->where('occurrence.start_at', '>=', now())->orderBy('occurrence.start_at')->limit(5)->get(),
            ] : null,
            'asdosOverview' => $isAsdos ? [
                'offerings' => $assistantOfferings,
                'schedules' => $this->studentAssistantSessions($user, $period)->where('occurrence.start_at', '>=', now())->orderBy('occurrence.start_at')->limit(5)->get(),
            ] : null,
        ]);
    }

    private function shellData(User $user, ?object $period): array
    {
        $user->loadMissing('role');
        $roleName = $user->role?->name;
        $dashboardRoute = match ($roleName) {
            'super_admin' => 'dashboard.super_admin',
            'admin' => 'dashboard.admin',
            'lecturer' => 'dashboard.lecturer',
            'student' => 'dashboard.student',
            default => abort(403),
        };

        return [
            'dashboardUser' => $user,
            'roleLabel' => Role::displayLabelFor($user->role?->name, $user->role?->label),
            'dashboardRoute' => $dashboardRoute,
            'sidebarHeading' => match ($roleName) {
                'super_admin' => 'Administrasi sistem',
                'admin' => 'Operasional akademik',
                'lecturer' => 'Pengajaran & supervisi',
                'student' => 'Ruang akademik saya',
                default => 'INFORUM',
            },
            'sidebarItems' => array_merge([
                ['label' => 'Dashboard', 'route' => $dashboardRoute, 'active' => $dashboardRoute],
            ], match ($roleName) {
                'super_admin' => [
                    ['label' => 'Kelola akun', 'route' => 'admin.users.index', 'active' => 'admin.users.*'],
                    ['label' => 'Semester', 'route' => 'admin.academic-periods.index', 'active' => 'admin.academic-periods.*'],
                    ['label' => 'Data akademik', 'route' => 'admin.master-data.catalogs', 'active' => 'admin.master-data.*'],
                ],
                'admin' => [
                    ['label' => 'Kuliah dan praktikum', 'route' => 'admin.academic-operations.index', 'active' => 'admin.academic-operations.*'],
                    ['label' => 'Jadwal & ruangan', 'route' => 'admin.schedules.index', 'active' => 'admin.schedules.*'],
                    ['label' => 'Ujian', 'route' => 'admin.exams.index', 'active' => 'admin.exams.*'],
                    ['label' => 'Bimbingan mahasiswa', 'route' => 'admin.supervision-reviews.index', 'active' => 'admin.supervision-reviews.*'],
                    ['label' => 'Pengumuman', 'route' => 'admin.announcements.index', 'active' => 'admin.announcements.*'],
                    ['label' => 'Layanan mahasiswa', 'route' => 'admin.service-requests.index', 'active' => 'admin.service-requests.*'],
                ],
                'lecturer' => [
                    ['label' => 'Antrean bimbingan', 'route' => 'lecturer.queues.index', 'active' => 'lecturer.queues.*'],
                    ['label' => 'Bimbingan saya', 'route' => 'lecturer.supervision.index', 'active' => 'lecturer.supervision.*'],
                ],
                'student' => [
                    ['label' => 'Antrean bimbingan', 'route' => 'student.queues.index', 'active' => 'student.queues.*'],
                    ['label' => 'Ujian saya', 'route' => 'student.exams.index', 'active' => 'student.exams.*'],
                    ['label' => 'Pengumuman', 'route' => 'student.announcements.index', 'active' => 'student.announcements.*'],
                    ['label' => 'Layanan saya', 'route' => 'student.service-requests.index', 'active' => 'student.service-requests.*'],
                    ['label' => 'Riwayat bimbingan', 'route' => 'student.supervision.index', 'active' => 'student.supervision.*'],
                ],
                default => [],
            }),
            'activePeriod' => $period,
            'notifications' => DB::table('notifications')
                ->where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(['id', 'type', 'data', 'title', 'message', 'read_at', 'created_at']),
            'unreadNotifications' => DB::table('notifications')
                ->where('user_id', $user->id)
                ->whereNull('read_at')
                ->count(),
        ];
    }

    private function activeAcademicPeriod(): ?object
    {
        return DB::table('academic_periods')
            ->where('is_active', true)
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->first();
    }

    private function stat(string $label, int $value, string $description, string $symbol): array
    {
        return compact('label', 'value', 'description', 'symbol');
    }

    private function userCountForRole(string $roleName): int
    {
        return DB::table('users')
            ->join('roles', 'roles.id', '=', 'users.role_id')
            ->where('roles.name', $roleName)
            ->count();
    }

    private function countDistinct(Builder $query, string $column): int
    {
        return DB::query()
            ->fromSub((clone $query)->reorder()->select($column)->distinct(), 'dashboard_rows')
            ->count();
    }

    private function applyPeriod(Builder $query, string $column, ?object $period): Builder
    {
        return $period === null ? $query : $query->where($column, $period->id);
    }

    private function activeAssignments(User $user, ?object $period): Collection
    {
        $query = DB::table('user_assignments as assignment')
            ->join('assignment_types as type', 'type.id', '=', 'assignment.assignment_type_id')
            ->where('assignment.user_id', $user->id)
            ->where('assignment.is_active', true)
            ->where(function (Builder $query): void {
                $query->whereNull('assignment.starts_on')
                    ->orWhereDate('assignment.starts_on', '<=', now()->toDateString());
            })
            ->where(function (Builder $query): void {
                $query->whereNull('assignment.ends_on')
                    ->orWhereDate('assignment.ends_on', '>=', now()->toDateString());
            });

        if ($period !== null) {
            $query->where(function (Builder $query) use ($period): void {
                $query->whereNull('assignment.academic_period_id')
                    ->orWhere('assignment.academic_period_id', $period->id);
            });
        }

        return $query->select('type.code', 'type.name', 'assignment.academic_period_id')
            ->orderBy('type.name')
            ->get();
    }

    private function publishedAnnouncements(): Builder
    {
        return DB::table('announcements as announcement')
            ->leftJoin('announcement_categories as category', 'category.id', '=', 'announcement.announcement_category_id')
            ->where('announcement.status', 'published')
            ->whereNotNull('announcement.published_at')
            ->where('announcement.published_at', '<=', now())
            ->where(function (Builder $query): void {
                $query->whereNull('announcement.expires_at')
                    ->orWhere('announcement.expires_at', '>=', now());
            })
            ->select('announcement.title', 'announcement.body', 'announcement.published_at', 'category.name as category_name');
    }

    private function upcomingExamSchedules(?object $period): Builder
    {
        $query = DB::table('exam_schedules as es')
            ->join('exam_registrations as registration', 'registration.id', '=', 'es.exam_registration_id')
            ->join('project_assignments as project', 'project.id', '=', 'registration.project_assignment_id')
            ->where('es.status', 'scheduled')
            ->where('es.start_at', '>=', now())
            ->select('es.start_at', 'es.end_at', 'es.status', 'registration.exam_type', 'project.title as project_title');

        return $this->applyPeriod($query, 'project.academic_period_id', $period);
    }

    private function lecturerCourses(User $user, ?object $period): Builder
    {
        $query = DB::table('course_instructors as instructor')
            ->join('course_offerings as offering', 'offering.id', '=', 'instructor.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->leftJoin('academic_periods as period', 'period.id', '=', 'offering.academic_period_id')
            ->where('instructor.lecturer_id', $user->id)
            ->select('offering.id', 'course.code', 'course.name', 'course.credits', 'instructor.teaching_period', 'period.name as period_name')
            ->distinct();

        return $this->applyPeriod($query, 'offering.academic_period_id', $period);
    }

    private function lecturerClassSessions(User $user, ?object $period): Builder
    {
        $query = DB::table('class_schedule_series as series')
            ->join('course_instructors as instructor', 'instructor.id', '=', 'series.course_instructor_id')
            ->join('course_offerings as offering', 'offering.id', '=', 'series.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('class_committees as committee', 'committee.id', '=', 'series.class_committee_id')
            ->join('class_sections as section', 'section.id', '=', 'committee.class_section_id')
            ->join('class_schedule_occurrences as occurrence', 'occurrence.class_schedule_series_id', '=', 'series.id')
            ->leftJoin('room_reservations as reservation', 'reservation.class_schedule_occurrence_id', '=', 'occurrence.id')
            ->leftJoin('rooms as room', 'room.id', '=', 'reservation.room_id')
            ->where('instructor.lecturer_id', $user->id)
            ->whereColumn('instructor.course_offering_id', 'offering.id')
            ->whereColumn('committee.class_section_id', 'offering.class_section_id')
            ->whereColumn('committee.academic_period_id', 'offering.academic_period_id')
            ->where('series.is_active', true)
            ->where('committee.is_active', true)
            ->where('occurrence.status', 'scheduled')
            ->select('occurrence.id', 'occurrence.start_at', 'occurrence.end_at', 'occurrence.status', 'course.code as course_code', 'course.name as course_name', 'section.name as section_name', 'room.name as room_name')
            ->distinct();

        return $this->applyPeriod($query, 'offering.academic_period_id', $period);
    }

    private function lecturerPracticalSessions(User $user, ?object $period): Builder
    {
        $query = DB::table('practical_schedule_series as series')
            ->join('practical_offerings as practical', 'practical.id', '=', 'series.practical_offering_id')
            ->join('practical_group_assignments as group_assignment', 'group_assignment.id', '=', 'series.practical_group_assignment_id')
            ->join('practical_assistants as assistant', 'assistant.id', '=', 'series.practical_assistant_id')
            ->join('course_offerings as offering', 'offering.id', '=', 'practical.course_offering_id')
            ->join('course_instructors as instructor', 'instructor.course_offering_id', '=', 'offering.id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('practical_schedule_occurrences as occurrence', 'occurrence.practical_schedule_series_id', '=', 'series.id')
            ->leftJoin('practical_groups as practical_group', 'practical_group.id', '=', 'group_assignment.practical_group_id')
            ->leftJoin('room_reservations as reservation', 'reservation.practical_schedule_occurrence_id', '=', 'occurrence.id')
            ->leftJoin('rooms as room', 'room.id', '=', 'reservation.room_id')
            ->where('instructor.lecturer_id', $user->id)
            ->whereColumn('group_assignment.practical_offering_id', 'practical.id')
            ->whereColumn('assistant.practical_offering_id', 'practical.id')
            ->where('series.is_active', true)
            ->where('occurrence.status', 'scheduled')
            ->select('occurrence.id', 'occurrence.start_at', 'occurrence.end_at', 'occurrence.status', 'course.code as course_code', 'course.name as course_name', 'practical.name as practical_name', 'practical_group.name as group_name', 'room.name as room_name')
            ->distinct();

        return $this->applyPeriod($query, 'offering.academic_period_id', $period);
    }

    private function lecturerQueueRequests(User $user): Builder
    {
        return DB::table('queue_requests as request')
            ->join('queue_sessions as session', 'session.id', '=', 'request.queue_session_id')
            ->join('users as student', 'student.id', '=', 'request.student_id')
            ->leftJoin('project_assignments as project', 'project.id', '=', 'request.project_assignment_id')
            ->leftJoin('queue_allocations as allocation', 'allocation.queue_request_id', '=', 'request.id')
            ->where('session.lecturer_id', $user->id)
            ->where('request.status', 'registered')
            ->select('request.id', 'request.student_id', 'request.queue_session_id', 'request.status', 'request.request_type', 'request.created_at', 'session.title as session_title', 'student.name as student_name', 'project.title as project_title', 'allocation.queue_number');
    }

    private function lecturerProjects(User $user, ?object $period): Builder
    {
        $query = DB::table('project_assignments as project')
            ->join('project_supervisors as supervisor', 'supervisor.project_assignment_id', '=', 'project.id')
            ->join('project_types as type', 'type.id', '=', 'project.project_type_id')
            ->where('supervisor.lecturer_id', $user->id)
            ->where('project.status', 'active')
            ->select('project.id', 'project.title', 'type.name as project_type', 'project.status')
            ->distinct();

        return $this->applyPeriod($query, 'project.academic_period_id', $period);
    }

    private function studentAcademicRecord(User $user, ?object $period): ?object
    {
        $query = DB::table('student_academic_records as record')
            ->join('academic_periods as period', 'period.id', '=', 'record.academic_period_id')
            ->join('cohorts as cohort', 'cohort.id', '=', 'record.cohort_id')
            ->leftJoin('class_sections as section', 'section.id', '=', 'record.class_section_id')
            ->leftJoin('practical_groups as practical_group', 'practical_group.id', '=', 'record.practical_group_id')
            ->where('record.student_id', $user->id)
            ->where('record.status', 'active')
            ->select('record.id', 'record.academic_period_id', 'record.cohort_id', 'record.class_section_id', 'record.practical_group_id', 'record.semester', 'period.name as period_name', 'cohort.name as cohort_name', 'cohort.year as cohort_year', 'section.name as section_name', 'practical_group.name as practical_group_name');

        if ($period !== null) {
            $query->where('record.academic_period_id', $period->id);
        } else {
            $query->orderByDesc('period.starts_on');
        }

        return $query->orderByDesc('record.id')->first();
    }

    private function studentCourses(?object $record): Builder
    {
        $query = DB::table('course_offerings as offering')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->select('offering.id', 'course.code', 'course.name', 'course.credits');

        if ($record === null) {
            return $query->whereRaw('1 = 0');
        }

        $query->where('offering.academic_period_id', $record->academic_period_id)
            ->where(function (Builder $query) use ($record): void {
                $query->whereNull('offering.class_section_id')
                    ->orWhere('offering.class_section_id', $record->class_section_id);
            });

        return $query->distinct();
    }

    private function studentClassSessions(?object $record): Builder
    {
        $query = DB::table('class_schedule_series as series')
            ->join('class_committees as committee', 'committee.id', '=', 'series.class_committee_id')
            ->join('course_offerings as offering', 'offering.id', '=', 'series.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('class_schedule_occurrences as occurrence', 'occurrence.class_schedule_series_id', '=', 'series.id')
            ->leftJoin('room_reservations as reservation', 'reservation.class_schedule_occurrence_id', '=', 'occurrence.id')
            ->leftJoin('rooms as room', 'room.id', '=', 'reservation.room_id')
            ->where('series.is_active', true)
            ->where('committee.is_active', true)
            ->where('occurrence.status', 'scheduled')
            ->select('occurrence.id', 'occurrence.start_at', 'occurrence.end_at', 'occurrence.status', 'course.code as course_code', 'course.name as course_name', 'room.name as room_name')
            ->distinct();

        if ($record === null || $record->class_section_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('committee.class_section_id', $record->class_section_id)
            ->where('committee.academic_period_id', $record->academic_period_id)
            ->where(function (Builder $query): void {
                $query->whereNull('committee.starts_on')
                    ->orWhereDate('committee.starts_on', '<=', now()->toDateString());
            })
            ->where(function (Builder $query): void {
                $query->whereNull('committee.ends_on')
                    ->orWhereDate('committee.ends_on', '>=', now()->toDateString());
            })
            ->whereColumn('offering.class_section_id', 'committee.class_section_id')
            ->whereColumn('offering.academic_period_id', 'committee.academic_period_id');
    }

    private function studentPracticalSessions(?object $record): Builder
    {
        $query = DB::table('practical_schedule_series as series')
            ->join('practical_group_assignments as group_assignment', 'group_assignment.id', '=', 'series.practical_group_assignment_id')
            ->join('practical_offerings as practical', 'practical.id', '=', 'series.practical_offering_id')
            ->join('course_offerings as offering', 'offering.id', '=', 'practical.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('practical_schedule_occurrences as occurrence', 'occurrence.practical_schedule_series_id', '=', 'series.id')
            ->leftJoin('room_reservations as reservation', 'reservation.practical_schedule_occurrence_id', '=', 'occurrence.id')
            ->leftJoin('rooms as room', 'room.id', '=', 'reservation.room_id')
            ->where('series.is_active', true)
            ->where('occurrence.status', 'scheduled')
            ->whereColumn('group_assignment.practical_offering_id', 'practical.id')
            ->select('occurrence.id', 'occurrence.start_at', 'occurrence.end_at', 'occurrence.status', 'course.code as course_code', 'course.name as course_name', 'practical.name as practical_name', 'room.name as room_name')
            ->distinct();

        if ($record === null || $record->practical_group_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('group_assignment.practical_group_id', $record->practical_group_id)
            ->where('offering.academic_period_id', $record->academic_period_id);
    }

    private function studentProjects(User $user, ?object $period): Builder
    {
        $query = DB::table('project_assignments as project')
            ->join('project_assignment_members as member', 'member.project_assignment_id', '=', 'project.id')
            ->join('project_types as type', 'type.id', '=', 'project.project_type_id')
            ->leftJoin('project_supervisors as supervisor', 'supervisor.project_assignment_id', '=', 'project.id')
            ->leftJoin('users as lecturer', 'lecturer.id', '=', 'supervisor.lecturer_id')
            ->where('member.student_id', $user->id)
            ->where('project.status', 'active')
            ->select('project.id', 'project.title', 'type.name as project_type', 'project.project_mode', 'project.status', 'lecturer.name as supervisor_name')
            ->distinct();

        return $this->applyPeriod($query, 'project.academic_period_id', $period);
    }

    private function studentSupervisionRecords(User $user): Builder
    {
        return DB::table('supervision_records as record')
            ->join('project_assignments as project', 'project.id', '=', 'record.project_assignment_id')
            ->join('project_assignment_members as member', 'member.project_assignment_id', '=', 'project.id')
            ->leftJoin('users as lecturer', 'lecturer.id', '=', 'record.lecturer_id')
            ->where('member.student_id', $user->id)
            ->select('record.supervised_at', 'record.status', 'record.notes', 'project.title as project_title', 'lecturer.name as lecturer_name')
            ->orderByDesc('record.supervised_at');
    }

    private function studentExamSchedules(User $user, ?object $period): Builder
    {
        $query = DB::table('exam_schedules as schedule')
            ->join('exam_registrations as registration', 'registration.id', '=', 'schedule.exam_registration_id')
            ->join('project_assignments as project', 'project.id', '=', 'registration.project_assignment_id')
            ->join('project_assignment_members as member', 'member.project_assignment_id', '=', 'project.id')
            ->where('member.student_id', $user->id)
            ->where('schedule.status', 'scheduled')
            ->where('schedule.start_at', '>=', now())
            ->select('schedule.start_at', 'schedule.end_at', 'schedule.status', 'registration.exam_type', 'registration.documents_status', 'project.title as project_title');

        return $this->applyPeriod($query, 'project.academic_period_id', $period);
    }

    private function studentAnnouncements(User $user, ?object $record): Builder
    {
        $query = $this->publishedAnnouncements()
            ->leftJoin('announcement_targets as target', 'target.announcement_id', '=', 'announcement.id')
            ->addSelect('announcement.id', 'target.target_type');

        return $query
            ->where(function (Builder $targets) use ($user, $record): void {
                $targets->where('target.target_type', 'all_students')
                    ->orWhere(function (Builder $target) use ($user): void {
                        $target->where('target.target_type', 'student')
                            ->where('target.student_id', $user->id);
                    });

                if ($record !== null) {
                    if ($record->cohort_id !== null) {
                        $targets->orWhere(fn (Builder $target) => $target->where('target.target_type', 'cohort')->where('target.cohort_id', $record->cohort_id));
                    }

                    if ($record->class_section_id !== null) {
                        $targets->orWhere(fn (Builder $target) => $target->where('target.target_type', 'class_section')->where('target.class_section_id', $record->class_section_id));
                    }

                    if ($record->practical_group_id !== null) {
                        $targets->orWhere(fn (Builder $target) => $target->where('target.target_type', 'practical_group')->where('target.practical_group_id', $record->practical_group_id));
                    }
                }

                $targets->orWhere(function (Builder $target) use ($user): void {
                    $target->where('target.target_type', 'project_assignment')
                        ->whereIn('target.project_assignment_id', function ($projects) use ($user): void {
                            $projects->select('project_assignment_id')
                                ->from('project_assignment_members')
                                ->where('student_id', $user->id);
                        });
                });
            })
            ->select('announcement.id', 'announcement.title', 'announcement.body', 'announcement.published_at', 'category.name as category_name', 'target.target_type')
            ->distinct();
    }

    private function studentCommittees(User $user, ?object $period): Builder
    {
        $query = $this->studentCommitteeQuery($user, $period);

        return $query->select('committee.id', 'section.name as section_name', 'cohort.name as cohort_name', 'period.name as period_name');
    }

    private function studentCommitteeQuery(User $user, ?object $period): Builder
    {
        $query = DB::table('class_committees as committee')
            ->join('class_sections as section', 'section.id', '=', 'committee.class_section_id')
            ->join('cohorts as cohort', 'cohort.id', '=', 'section.cohort_id')
            ->join('academic_periods as period', 'period.id', '=', 'committee.academic_period_id')
            ->where('committee.student_id', $user->id)
            ->where('committee.is_active', true)
            ->where(function (Builder $query): void {
                $query->whereNull('committee.starts_on')
                    ->orWhereDate('committee.starts_on', '<=', now()->toDateString());
            })
            ->where(function (Builder $query): void {
                $query->whereNull('committee.ends_on')
                    ->orWhereDate('committee.ends_on', '>=', now()->toDateString());
            });

        return $this->applyPeriod($query, 'committee.academic_period_id', $period);
    }

    private function studentCommitteeSessions(User $user, ?object $period): Builder
    {
        return $this->studentClassSessionsForCommittees($user, $period);
    }

    private function studentClassSessionsForCommittees(User $user, ?object $period): Builder
    {
        $query = DB::table('class_schedule_series as series')
            ->join('class_committees as committee', 'committee.id', '=', 'series.class_committee_id')
            ->join('course_offerings as offering', 'offering.id', '=', 'series.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('class_schedule_occurrences as occurrence', 'occurrence.class_schedule_series_id', '=', 'series.id')
            ->leftJoin('room_reservations as reservation', 'reservation.class_schedule_occurrence_id', '=', 'occurrence.id')
            ->leftJoin('rooms as room', 'room.id', '=', 'reservation.room_id')
            ->where('committee.student_id', $user->id)
            ->where('committee.is_active', true)
            ->where('series.is_active', true)
            ->where('occurrence.status', 'scheduled')
            ->whereColumn('committee.class_section_id', 'offering.class_section_id')
            ->whereColumn('committee.academic_period_id', 'offering.academic_period_id')
            ->select('occurrence.id', 'occurrence.start_at', 'occurrence.end_at', 'occurrence.status', 'course.code as course_code', 'course.name as course_name', 'room.name as room_name')
            ->distinct();

        return $this->applyPeriod($query, 'offering.academic_period_id', $period);
    }

    private function studentAssistantOfferings(User $user, ?object $period): Builder
    {
        $query = DB::table('practical_assistants as assistant')
            ->join('practical_offerings as practical', 'practical.id', '=', 'assistant.practical_offering_id')
            ->join('course_offerings as offering', 'offering.id', '=', 'practical.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->where('assistant.assistant_id', $user->id)
            ->select('practical.id', 'practical.name as practical_name', 'course.code as course_code', 'course.name as course_name')
            ->distinct();

        return $this->applyPeriod($query, 'offering.academic_period_id', $period);
    }

    private function studentAssistantSessions(User $user, ?object $period): Builder
    {
        $query = DB::table('practical_schedule_series as series')
            ->join('practical_assistants as assistant', 'assistant.id', '=', 'series.practical_assistant_id')
            ->join('practical_offerings as practical', 'practical.id', '=', 'series.practical_offering_id')
            ->join('practical_group_assignments as group_assignment', 'group_assignment.id', '=', 'series.practical_group_assignment_id')
            ->join('practical_groups as practical_group', 'practical_group.id', '=', 'group_assignment.practical_group_id')
            ->join('course_offerings as offering', 'offering.id', '=', 'practical.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('practical_schedule_occurrences as occurrence', 'occurrence.practical_schedule_series_id', '=', 'series.id')
            ->leftJoin('room_reservations as reservation', 'reservation.practical_schedule_occurrence_id', '=', 'occurrence.id')
            ->leftJoin('rooms as room', 'room.id', '=', 'reservation.room_id')
            ->where('assistant.assistant_id', $user->id)
            ->where('series.is_active', true)
            ->where('occurrence.status', 'scheduled')
            ->whereColumn('group_assignment.practical_offering_id', 'practical.id')
            ->whereColumn('assistant.practical_offering_id', 'practical.id')
            ->select('occurrence.id', 'occurrence.start_at', 'occurrence.end_at', 'occurrence.status', 'course.code as course_code', 'course.name as course_name', 'practical.name as practical_name', 'practical_group.name as group_name', 'room.name as room_name')
            ->distinct();

        return $this->applyPeriod($query, 'offering.academic_period_id', $period);
    }
}
