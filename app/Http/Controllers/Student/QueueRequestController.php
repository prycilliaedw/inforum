<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Dashboards\DashboardDataService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QueueRequestController extends Controller
{
    public function index(Request $request, DashboardDataService $dashboard): View
    {
        $student = $request->user();
        $sessions = DB::table('queue_sessions as session')
            ->join('users as lecturer', 'lecturer.id', '=', 'session.lecturer_id')
            ->leftJoin('project_types as type', 'type.id', '=', 'session.project_type_id')
            ->where('session.status', 'open')
            ->where('session.registration_closes_at', '>=', now())
            ->where(function (Builder $query): void {
                $query->whereNull('session.registration_opens_at')
                    ->orWhere('session.registration_opens_at', '<=', now());
            })
            ->select('session.id', 'session.lecturer_id', 'session.title', 'session.description', 'session.registration_closes_at', 'session.starts_at', 'session.project_type_id', 'type.name as project_type_name', 'lecturer.name as lecturer_name')
            ->orderBy('session.registration_closes_at')
            ->get();

        $projects = DB::table('project_assignment_members as member')
            ->join('project_assignments as project', 'project.id', '=', 'member.project_assignment_id')
            ->join('project_types as type', 'type.id', '=', 'project.project_type_id')
            ->leftJoin('project_supervisors as supervisor', 'supervisor.project_assignment_id', '=', 'project.id')
            ->where('member.student_id', $student->id)
            ->where('project.status', 'active')
            ->select('project.id', 'project.title', 'project.project_type_id', 'type.name as project_type_name')
            ->selectRaw('GROUP_CONCAT(DISTINCT supervisor.lecturer_id) as supervisor_ids')
            ->groupBy('project.id', 'project.title', 'project.project_type_id', 'type.name')
            ->orderBy('project.title')
            ->get();

        $requests = DB::table('queue_requests as request')
            ->join('queue_sessions as session', 'session.id', '=', 'request.queue_session_id')
            ->join('users as lecturer', 'lecturer.id', '=', 'session.lecturer_id')
            ->leftJoin('project_assignments as project', 'project.id', '=', 'request.project_assignment_id')
            ->leftJoin('queue_allocations as allocation', 'allocation.queue_request_id', '=', 'request.id')
            ->where(function (Builder $query) use ($student): void {
                $query->where('request.student_id', $student->id)
                    ->orWhereExists(function (Builder $member) use ($student): void {
                        $member->selectRaw('1')->from('project_assignment_members as project_member')
                            ->whereColumn('project_member.project_assignment_id', 'request.project_assignment_id')
                            ->where('project_member.student_id', $student->id);
                    });
            })
            ->select('request.id', 'request.request_type', 'request.status', 'request.created_at', 'session.title as session_title', 'session.registration_closes_at', 'lecturer.name as lecturer_name', 'project.title as project_title', 'allocation.queue_number')
            ->orderByDesc('request.created_at')
            ->paginate(15)
            ->withQueryString();

        return view('student.queues.index', array_merge(
            $dashboard->pageShell($student, 'Antrean bimbingan', 'Daftar ke sesi bimbingan yang tersedia.'),
            ['sessions' => $sessions, 'projects' => $projects, 'requests' => $requests]
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $student = $request->user();
        $data = $request->validate([
            'queue_session_id' => ['required', 'integer', 'exists:queue_sessions,id'],
            'request_type' => ['required', Rule::in(['individual', 'project_group'])],
            'project_assignment_id' => ['nullable', 'integer', 'required_if:request_type,project_group', 'exists:project_assignments,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['request_type'] === 'individual') {
            $data['project_assignment_id'] = null;
        } else {
            $member = DB::table('project_assignment_members')
                ->where('project_assignment_id', $data['project_assignment_id'])
                ->where('student_id', $student->id)
                ->exists();
            if (! $member) {
                throw ValidationException::withMessages(['project_assignment_id' => 'Pilih proyek yang terdaftar atas nama Anda.']);
            }
        }

        DB::transaction(function () use ($data, $student): void {
            $session = DB::table('queue_sessions')->where('id', $data['queue_session_id'])->lockForUpdate()->first();
            if ($session === null || $session->status !== 'open' || now()->lt($session->registration_opens_at) || now()->gt($session->registration_closes_at)) {
                throw ValidationException::withMessages(['queue_session_id' => 'Pendaftaran sesi ini belum dibuka atau sudah ditutup.']);
            }

            if ($data['request_type'] === 'project_group') {
                $project = DB::table('project_assignments as project')
                    ->join('project_supervisors as supervisor', 'supervisor.project_assignment_id', '=', 'project.id')
                    ->where('project.id', $data['project_assignment_id'])
                    ->where('supervisor.lecturer_id', $session->lecturer_id)
                    ->select('project.project_type_id')
                    ->first();
                if ($project === null || ($session->project_type_id !== null && (int) $project->project_type_id !== (int) $session->project_type_id)) {
                    throw ValidationException::withMessages(['project_assignment_id' => 'Sesi ini tidak menerima proyek yang dipilih.']);
                }
            }

            $duplicate = DB::table('queue_requests')->where('queue_session_id', $session->id)
                ->where(function (Builder $query) use ($data, $student): void {
                    if ($data['request_type'] === 'project_group') {
                        $query->where('student_id', $student->id)
                            ->orWhere('project_assignment_id', $data['project_assignment_id']);
                    } else {
                        $query->where('student_id', $student->id);
                    }
                })->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['queue_session_id' => 'Anda atau kelompok Anda sudah terdaftar pada sesi ini.']);
            }

            $now = now();
            $requestId = DB::table('queue_requests')->insertGetId([
                'queue_session_id' => $session->id,
                'request_type' => $data['request_type'],
                'student_id' => $student->id,
                'project_assignment_id' => $data['project_assignment_id'] ?? null,
                'status' => 'registered',
                'notes' => $data['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $nextNumber = (int) DB::table('queue_allocations')->where('queue_session_id', $session->id)->max('queue_number') + 1;
            DB::table('queue_allocations')->insert([
                'queue_request_id' => $requestId,
                'queue_session_id' => $session->id,
                'queue_number' => $nextNumber,
                'assigned_by' => $session->lecturer_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('queue_status_histories')->insert([
                'queue_request_id' => $requestId,
                'changed_by' => $student->id,
                'old_status' => null,
                'new_status' => 'registered',
                'notes' => $data['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $recipientIds = $data['request_type'] === 'project_group'
                ? DB::table('project_assignment_members')->where('project_assignment_id', $data['project_assignment_id'])->pluck('student_id')
                : collect([$student->id]);
            foreach ($recipientIds as $recipientId) {
                DB::table('notifications')->insert([
                    'user_id' => $recipientId,
                    'type' => 'queue_request',
                    'title' => 'Pendaftaran antrean berhasil',
                    'message' => 'Nomor antrean Anda: '.$nextNumber.'. Sesi: '.$session->title.'.',
                    'data' => json_encode(['queue_request_id' => $requestId, 'queue_session_id' => $session->id]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            DB::table('activity_logs')->insert([
                'user_id' => $student->id,
                'action' => 'registered',
                'module' => 'queue_requests',
                'description' => "Registered for queue request {$requestId}.",
                'ip_address' => request()->ip(),
                'created_at' => $now,
            ]);
        });

        return redirect()->route('student.queues.index')->with('status', 'Pendaftaran antrean berhasil. Nomor antrean dan pemberitahuan sudah tersedia.');
    }
}
