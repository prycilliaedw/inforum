<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupervisionController extends Controller
{
    public function index(Request $request, DashboardDataService $dashboard): View
    {
        $records = DB::table('supervision_records as record')
            ->join('project_assignments as project', 'project.id', '=', 'record.project_assignment_id')
            ->leftJoin('queue_requests as queue_request', 'queue_request.id', '=', 'record.queue_request_id')
            ->where('record.lecturer_id', $request->user()->id)
            ->select('record.*', 'project.title as project_title', 'queue_request.request_type')
            ->orderByDesc('record.supervised_at')
            ->paginate(15);

        return view('lecturer.supervision.index', array_merge(
            $dashboard->pageShell($request->user(), 'Bimbingan saya', 'Periksa catatan bimbingan dan kirim hasilnya kepada mahasiswa.'),
            ['records' => $records]
        ));
    }

    public function storeValidation(int $supervisionRecord, Request $request): RedirectResponse
    {
        /** @var User $lecturer */
        $lecturer = $request->user();
        $notes = $request->validate([
            'notes' => ['required', 'string', 'max:5000'],
        ])['notes'];

        DB::transaction(function () use ($supervisionRecord, $lecturer, $notes): void {
            $record = DB::table('supervision_records')
                ->where('id', $supervisionRecord)
                ->where('lecturer_id', $lecturer->id)
                ->lockForUpdate()
                ->first();

            abort_if($record === null, 404);

            $version = (int) DB::table('supervision_validations')
                ->where('supervision_record_id', $record->id)
                ->max('version_number') + 1;

            DB::table('supervision_validations')->insert([
                'supervision_record_id' => $record->id,
                'lecturer_id' => $lecturer->id,
                'version_number' => $version,
                'status' => 'pending_student_response',
                'validated_at' => now(),
                'notes' => $notes,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('activity_logs')->insert([
                'user_id' => $lecturer->id,
                'action' => 'validated',
                'module' => 'supervision',
                'description' => "Created validation version {$version} for supervision record {$record->id}.",
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);
        });

        return back()->with('status', 'Validasi supervisi berhasil dicatat.');
    }
}
