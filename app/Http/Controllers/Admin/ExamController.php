<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
use App\Services\Scheduling\RoomAvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExamController extends Controller
{
    private const EXAM_TYPES = ['capstone_defense', 'internship_defense', 'proposal_seminar', 'result_seminar', 'thesis_defense'];

    public function index(Request $request, DashboardDataService $dashboard): View
    {
        $registrations = DB::table('exam_registrations as registration')
            ->join('project_assignments as project', 'project.id', '=', 'registration.project_assignment_id')
            ->join('project_types as type', 'type.id', '=', 'project.project_type_id')
            ->join('academic_periods as period', 'period.id', '=', 'project.academic_period_id')
            ->leftJoin('exam_schedules as schedule', 'schedule.exam_registration_id', '=', 'registration.id')
            ->leftJoin('room_reservations as reservation', 'reservation.exam_schedule_id', '=', 'schedule.id')
            ->leftJoin('rooms as room', 'room.id', '=', 'reservation.room_id')
            ->select(
                'registration.id as registration_id',
                'registration.exam_type',
                'registration.documents_status',
                'registration.documents_complete_at',
                'project.id as project_id',
                'project.title as project_title',
                'type.name as project_type',
                'period.name as period_name',
                'schedule.id as schedule_id',
                'schedule.start_at',
                'schedule.end_at',
                'schedule.status as schedule_status',
                'room.id as room_id',
                'room.code as room_code',
                'room.name as room_name'
            )
            ->orderByDesc('registration.created_at')
            ->orderBy('schedule.start_at')
            ->paginate(15)
            ->withQueryString();

        $projects = DB::table('project_assignments as project')
            ->join('project_types as type', 'type.id', '=', 'project.project_type_id')
            ->join('academic_periods as period', 'period.id', '=', 'project.academic_period_id')
            ->where('project.status', 'active')
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('project_assignment_members as member')
                    ->whereColumn('member.project_assignment_id', 'project.id');
            })
            ->orderBy('project.title')
            ->get(['project.id', 'project.title', 'type.name as project_type', 'period.name as period_name']);

        return view('admin.exams.index', array_merge(
            $dashboard->pageShell($request->user(), 'Ujian', 'Periksa berkas pendaftaran, tetapkan jadwal, dan pilih ruangan.'),
            [
                'registrations' => $registrations,
                'projects' => $projects,
                'rooms' => DB::table('rooms')->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
                'examTypes' => self::EXAM_TYPES,
            ]
        ));
    }

    public function storeRegistration(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'project_assignment_id' => ['required', 'integer', 'exists:project_assignments,id'],
            'exam_type' => ['required', Rule::in(self::EXAM_TYPES)],
        ]);
        $project = DB::table('project_assignments')
            ->where('id', $data['project_assignment_id'])
            ->where('status', 'active')
            ->first();
        if ($project === null || ! DB::table('project_assignment_members')->where('project_assignment_id', $project->id)->exists()) {
            throw ValidationException::withMessages([
                'project_assignment_id' => 'Pilih proyek aktif yang memiliki anggota mahasiswa.',
            ]);
        }
        if (DB::table('exam_registrations')
            ->where('project_assignment_id', $project->id)
            ->where('exam_type', $data['exam_type'])
            ->exists()) {
            throw ValidationException::withMessages(['exam_type' => 'Registrasi untuk jenis ujian ini sudah ada pada proyek tersebut.']);
        }

        $id = DB::transaction(function () use ($data, $project, $request): int {
            $id = DB::table('exam_registrations')->insertGetId([
                'project_assignment_id' => $project->id,
                'exam_type' => $data['exam_type'],
                'documents_status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->notifyProjectMembers((int) $project->id, 'Registrasi ujian dibuat', 'Administrasi Prodi telah membuat registrasi ujian; dokumen fisik perlu diperiksa.', 'exam_registration', [
                'exam_registration_id' => $id,
            ]);
            $this->logActivity($request->user(), 'created', 'exam_registrations', "Created exam registration {$id}.");

            return $id;
        });

        return redirect()->route('admin.exams.index')->with('status', "Registrasi ujian #{$id} berhasil dibuat.");
    }

    public function updateDocuments(int $registration, Request $request): RedirectResponse
    {
        $data = $request->validate([
            'documents_status' => ['required', Rule::in(['pending', 'complete', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $item = DB::table('exam_registrations')->where('id', $registration)->firstOrFail();
        if ($data['documents_status'] !== 'complete'
            && DB::table('exam_schedules')->where('exam_registration_id', $item->id)->where('status', 'scheduled')->exists()) {
            throw ValidationException::withMessages([
                'documents_status' => 'Dokumen tidak dapat dinyatakan belum lengkap selama jadwal ujian masih aktif.',
            ]);
        }

        DB::transaction(function () use ($item, $data, $request): void {
            DB::table('exam_registrations')->where('id', $item->id)->update([
                'documents_status' => $data['documents_status'],
                'documents_complete_at' => $data['documents_status'] === 'complete' ? now() : null,
                'documents_verified_by' => $data['documents_status'] === 'pending' ? null : $request->user()->id,
                'updated_at' => now(),
            ]);
            $this->notifyProjectMembers((int) $item->project_assignment_id, 'Status dokumen ujian diperbarui', 'Status dokumen ujian: '.str_replace('_', ' ', $data['documents_status']).'.', 'exam_registration', [
                'exam_registration_id' => $item->id,
                'notes' => $data['notes'] ?? null,
            ]);
            $this->logActivity($request->user(), 'documents_status_updated', 'exam_registrations', "Updated document status for exam registration {$item->id}.");
        });

        return redirect()->route('admin.exams.index')->with('status', 'Status dokumen ujian berhasil diperbarui.');
    }

    public function storeSchedule(int $registration, Request $request, RoomAvailabilityService $roomAvailability): RedirectResponse
    {
        $data = $request->validate([
            'start_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'end_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:start_at'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $examScheduleId = DB::transaction(function () use ($registration, $request, $data, $roomAvailability): int {
            $item = DB::table('exam_registrations')->where('id', $registration)->lockForUpdate()->firstOrFail();
            if ($item->documents_status !== 'complete') {
                throw ValidationException::withMessages(['registration' => 'Dokumen fisik harus dinyatakan lengkap sebelum ujian dijadwalkan.']);
            }
            if (DB::table('exam_schedules')->where('exam_registration_id', $item->id)->where('status', 'scheduled')->exists()) {
                throw ValidationException::withMessages(['registration' => 'Registrasi ini sudah memiliki jadwal aktif.']);
            }

            $members = DB::table('project_assignment_members')
                ->where('project_assignment_id', $item->project_assignment_id)
                ->pluck('student_id');
            if ($members->isEmpty()) {
                throw ValidationException::withMessages(['registration' => 'Proyek tidak memiliki peserta mahasiswa.']);
            }

            $room = DB::table('rooms')->where('id', $data['room_id'])->lockForUpdate()->first();
            if ($room === null || ! $room->is_active) {
                throw ValidationException::withMessages(['room_id' => 'Pilih ruangan yang masih aktif.']);
            }
            $startAt = str_replace('T', ' ', $data['start_at']).':00';
            $endAt = str_replace('T', ' ', $data['end_at']).':00';
            $roomAvailability->assertAvailable((int) $room->id, $startAt, $endAt);

            $scheduleId = DB::table('exam_schedules')->insertGetId([
                'exam_registration_id' => $item->id,
                'start_at' => $startAt,
                'end_at' => $endAt,
                'status' => 'scheduled',
                'created_by' => $request->user()->id,
                'notes' => $data['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('room_reservations')->insert([
                'room_id' => $room->id,
                'exam_schedule_id' => $scheduleId,
                'created_by' => $request->user()->id,
                'status' => 'reserved',
                'notes' => $data['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ($members as $memberId) {
                DB::table('exam_participants')->insert([
                    'exam_schedule_id' => $scheduleId,
                    'user_id' => $memberId,
                    'participant_role' => 'student',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->notifyProjectMembers((int) $item->project_assignment_id, 'Jadwal ujian ditetapkan', 'Jadwal ujian: '.Carbon::parse($startAt)->format('d/m/Y H:i').', ruang '.$room->name.'.', 'exam_schedule', [
                'exam_schedule_id' => $scheduleId,
            ]);
            $this->logActivity($request->user(), 'scheduled', 'exam_schedules', "Scheduled exam {$scheduleId} in room {$room->code}.");

            return $scheduleId;
        });

        return redirect()->route('admin.exams.index')->with('status', "Ujian berhasil dijadwalkan (#{$examScheduleId}).");
    }

    public function cancelSchedule(int $schedule, Request $request): RedirectResponse
    {
        DB::transaction(function () use ($schedule, $request): void {
            $item = DB::table('exam_schedules')->where('id', $schedule)->lockForUpdate()->firstOrFail();
            if ($item->status !== 'scheduled') {
                throw ValidationException::withMessages(['schedule' => 'Hanya jadwal ujian aktif yang dapat dibatalkan.']);
            }

            DB::table('exam_schedules')->where('id', $item->id)->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);
            DB::table('room_reservations')->where('exam_schedule_id', $item->id)->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);
            $projectId = DB::table('exam_registrations')->where('id', $item->exam_registration_id)->value('project_assignment_id');
            $this->notifyProjectMembers((int) $projectId, 'Jadwal ujian dibatalkan', 'Jadwal ujian telah dibatalkan oleh Administrasi Prodi.', 'exam_schedule', [
                'exam_schedule_id' => $item->id,
            ]);
            $this->logActivity($request->user(), 'cancelled', 'exam_schedules', "Cancelled exam schedule {$item->id}.");
        });

        return redirect()->route('admin.exams.index')->with('status', 'Jadwal ujian dan reservasi ruangannya dibatalkan.');
    }

    private function notifyProjectMembers(int $projectId, string $title, string $message, string $type, array $data): void
    {
        $now = now();
        $members = DB::table('project_assignment_members')->where('project_assignment_id', $projectId)->pluck('student_id');
        foreach ($members as $memberId) {
            DB::table('notifications')->insert([
                'user_id' => $memberId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => json_encode($data),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function logActivity(User $user, string $action, string $module, string $description): void
    {
        DB::table('activity_logs')->insert([
            'user_id' => $user->id,
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
