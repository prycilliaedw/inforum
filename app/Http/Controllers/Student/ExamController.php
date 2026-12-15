<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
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
        $studentId = $request->user()->id;
        $projects = DB::table('project_assignment_members as member')
            ->join('project_assignments as project', 'project.id', '=', 'member.project_assignment_id')
            ->join('project_types as type', 'type.id', '=', 'project.project_type_id')
            ->where('member.student_id', $studentId)
            ->where('project.status', 'active')
            ->orderBy('project.title')
            ->get(['project.id', 'project.title', 'type.name as project_type']);

        $registrations = DB::table('exam_registrations as registration')
            ->join('project_assignments as project', 'project.id', '=', 'registration.project_assignment_id')
            ->join('project_assignment_members as member', 'member.project_assignment_id', '=', 'project.id')
            ->leftJoin('exam_schedules as schedule', 'schedule.exam_registration_id', '=', 'registration.id')
            ->leftJoin('exam_participants as participant', function ($join) use ($studentId): void {
                $join->on('participant.exam_schedule_id', '=', 'schedule.id')
                    ->where('participant.user_id', '=', $studentId);
            })
            ->leftJoin('room_reservations as reservation', 'reservation.exam_schedule_id', '=', 'schedule.id')
            ->leftJoin('rooms as room', 'room.id', '=', 'reservation.room_id')
            ->where('member.student_id', $studentId)
            ->select(
                'registration.id',
                'registration.exam_type',
                'registration.documents_status',
                'project.title as project_title',
                'schedule.start_at',
                'schedule.end_at',
                'schedule.status as schedule_status',
                'participant.id as participant_id',
                'room.code as room_code',
                'room.name as room_name'
            )
            ->orderByDesc('registration.created_at')
            ->orderBy('schedule.start_at')
            ->paginate(15)
            ->withQueryString();

        return view('student.exams.index', array_merge(
            $dashboard->pageShell($request->user(), 'Ujian proyek', 'Daftarkan ujian dan periksa status berkas serta jadwal kelompok Anda.'),
            ['projects' => $projects, 'registrations' => $registrations, 'examTypes' => self::EXAM_TYPES]
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'project_assignment_id' => ['required', 'integer', 'exists:project_assignments,id'],
            'exam_type' => ['required', Rule::in(self::EXAM_TYPES)],
        ]);
        /** @var User $student */
        $student = $request->user();
        $isMember = DB::table('project_assignment_members as member')
            ->join('project_assignments as project', 'project.id', '=', 'member.project_assignment_id')
            ->where('member.project_assignment_id', $data['project_assignment_id'])
            ->where('member.student_id', $student->id)
            ->where('project.status', 'active')
            ->exists();
        if (! $isMember) {
            throw ValidationException::withMessages([
                'project_assignment_id' => 'Anda hanya dapat mendaftarkan ujian untuk proyek aktif yang Anda ikuti.',
            ]);
        }
        if (DB::table('exam_registrations')
            ->where('project_assignment_id', $data['project_assignment_id'])
            ->where('exam_type', $data['exam_type'])
            ->exists()) {
            throw ValidationException::withMessages(['exam_type' => 'Registrasi untuk jenis ujian ini sudah ada pada proyek tersebut.']);
        }

        DB::transaction(function () use ($data, $student): void {
            $registrationId = DB::table('exam_registrations')->insertGetId([
                'project_assignment_id' => $data['project_assignment_id'],
                'exam_type' => $data['exam_type'],
                'documents_status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $memberIds = DB::table('project_assignment_members')
                ->where('project_assignment_id', $data['project_assignment_id'])
                ->pluck('student_id');
            foreach ($memberIds as $memberId) {
                DB::table('notifications')->insert([
                    'user_id' => $memberId,
                    'type' => 'exam_registration',
                    'title' => 'Registrasi ujian kelompok diajukan',
                    'message' => 'Anggota kelompok telah mendaftarkan ujian. Tunggu pemeriksaan berkas oleh petugas.',
                    'data' => json_encode(['exam_registration_id' => $registrationId]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return redirect()->route('student.exams.index')->with('status', 'Registrasi ujian berhasil diajukan.');
    }
}
