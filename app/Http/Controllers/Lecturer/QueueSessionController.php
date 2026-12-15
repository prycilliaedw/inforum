<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Services\Dashboards\DashboardDataService;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QueueSessionController extends Controller
{
    public function index(Request $request, DashboardDataService $dashboard): View
    {
        $lecturer = $request->user();
        $sessions = DB::table('queue_sessions as session')
            ->leftJoin('project_types as type', 'type.id', '=', 'session.project_type_id')
            ->where('session.lecturer_id', $lecturer->id)
            ->select('session.*', 'type.name as project_type_name')
            ->selectSub(function ($query): void {
                $query->from('queue_requests')->selectRaw('COUNT(*)')
                    ->whereColumn('queue_requests.queue_session_id', 'session.id');
            }, 'request_count')
            ->orderByDesc('session.created_at')
            ->paginate(10, ['*'], 'sessions_page');

        $requests = DB::table('queue_requests as request')
            ->join('queue_sessions as session', 'session.id', '=', 'request.queue_session_id')
            ->join('users as student', 'student.id', '=', 'request.student_id')
            ->leftJoin('project_assignments as project', 'project.id', '=', 'request.project_assignment_id')
            ->leftJoin('queue_allocations as allocation', 'allocation.queue_request_id', '=', 'request.id')
            ->where('session.lecturer_id', $lecturer->id)
            ->select('request.id', 'request.request_type', 'request.status', 'request.created_at', 'student.name as student_name', 'project.title as project_title', 'session.title as session_title', 'allocation.queue_number')
            ->orderByDesc('request.created_at')
            ->paginate(15, ['*'], 'requests_page')
            ->withQueryString();

        return view('lecturer.queues.index', array_merge(
            $dashboard->pageShell($lecturer, 'Antrean bimbingan', 'Buka sesi dan pantau pendaftar bimbingan.'),
            [
                'sessions' => $sessions,
                'requests' => $requests,
                'projectTypes' => DB::table('project_types')->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            ]
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'project_type_id' => ['nullable', 'integer', Rule::exists('project_types', 'id')->where('is_active', true)],
            'registration_opens_at' => ['required', 'date'],
            'registration_closes_at' => ['required', 'date', 'after:registration_opens_at'],
            'starts_at' => ['nullable', 'date', 'after_or_equal:registration_closes_at'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $now = now();
            $sessionId = DB::table('queue_sessions')->insertGetId([
                'lecturer_id' => $request->user()->id,
                'project_type_id' => $data['project_type_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'registration_opens_at' => Carbon::parse($data['registration_opens_at'])->toDateTimeString(),
                'registration_closes_at' => Carbon::parse($data['registration_closes_at'])->toDateTimeString(),
                'starts_at' => isset($data['starts_at']) ? Carbon::parse($data['starts_at'])->toDateTimeString() : null,
                'status' => 'open',
                'created_by' => $request->user()->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('activity_logs')->insert([
                'user_id' => $request->user()->id,
                'action' => 'created',
                'module' => 'queue_sessions',
                'description' => "Opened queue session {$sessionId}.",
                'ip_address' => $request->ip(),
                'created_at' => $now,
            ]);
        });

        return back()->with('status', 'Sesi antrean bimbingan berhasil dibuat.');
    }

    public function close(int $queueSession, Request $request): RedirectResponse
    {
        $updated = DB::table('queue_sessions')
            ->where('id', $queueSession)
            ->where('lecturer_id', $request->user()->id)
            ->where('status', 'open')
            ->update(['status' => 'closed', 'updated_at' => now()]);

        abort_if($updated === 0, 404);

        DB::table('activity_logs')->insert([
            'user_id' => $request->user()->id,
            'action' => 'closed',
            'module' => 'queue_sessions',
            'description' => "Closed queue session {$queueSession}.",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('status', 'Pendaftaran sesi antrean sudah ditutup.');
    }
}
