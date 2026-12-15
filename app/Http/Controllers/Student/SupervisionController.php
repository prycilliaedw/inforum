<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupervisionController extends Controller
{
    public function index(Request $request, DashboardDataService $dashboard): View
    {
        $studentId = $request->user()->id;
        $records = DB::table('supervision_records as record')
            ->join('project_assignment_members as member', 'member.project_assignment_id', '=', 'record.project_assignment_id')
            ->join('project_assignments as project', 'project.id', '=', 'record.project_assignment_id')
            ->join('users as lecturer', 'lecturer.id', '=', 'record.lecturer_id')
            ->where('member.student_id', $studentId)
            ->select('record.id', 'record.supervised_at', 'record.notes', 'record.status', 'project.id as project_id', 'project.title as project_title', 'lecturer.name as lecturer_name')
            ->orderByDesc('record.supervised_at')
            ->paginate(15);

        $validationRows = DB::table('supervision_validations as validation')
            ->join('supervision_records as record', 'record.id', '=', 'validation.supervision_record_id')
            ->join('project_assignment_members as member', 'member.project_assignment_id', '=', 'record.project_assignment_id')
            ->leftJoin('supervision_student_responses as response', 'response.supervision_validation_id', '=', 'validation.id')
            ->leftJoin('users as respondent', 'respondent.id', '=', 'response.student_id')
            ->where('member.student_id', $studentId)
            ->whereNotExists(function (Builder $query): void {
                $query->selectRaw('1')
                    ->from('supervision_validations as newer')
                    ->whereColumn('newer.supervision_record_id', 'validation.supervision_record_id')
                    ->whereColumn('newer.version_number', '>', 'validation.version_number');
            })
            ->select(
                'validation.id',
                'validation.supervision_record_id',
                'validation.version_number',
                'validation.status',
                'validation.notes',
                'validation.created_at',
                'response.student_id as responded_by',
                'respondent.name as respondent_name'
            )
            ->orderByDesc('validation.created_at')
            ->limit(30)
            ->get();

        return view('student.supervision.index', array_merge(
            $dashboard->pageShell($request->user(), 'Riwayat bimbingan', 'Lihat catatan dosen dan tanggapan kelompok Anda.'),
            ['records' => $records, 'validations' => $validationRows]
        ));
    }

    public function respond(int $validation, Request $request): RedirectResponse
    {
        /** @var User $student */
        $student = $request->user();
        $validated = $request->validate([
            'response_status' => ['required', Rule::in(['confirmed', 'discrepancy_reported'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($validated['response_status'] === 'discrepancy_reported' && blank($validated['notes'] ?? null)) {
            throw ValidationException::withMessages([
                'notes' => 'Catatan wajib diisi saat melaporkan ketidaksesuaian.',
            ]);
        }

        DB::transaction(function () use ($validation, $student, $validated): void {
            $item = DB::table('supervision_validations as validation')
                ->join('supervision_records as record', 'record.id', '=', 'validation.supervision_record_id')
                ->join('project_assignment_members as member', 'member.project_assignment_id', '=', 'record.project_assignment_id')
                ->where('validation.id', $validation)
                ->where('member.student_id', $student->id)
                ->lockForUpdate()
                ->select('validation.id', 'validation.supervision_record_id', 'validation.version_number', 'record.project_assignment_id')
                ->first();

            abort_if($item === null, 404);

            $latestVersion = DB::table('supervision_validations')
                ->where('supervision_record_id', $item->supervision_record_id)
                ->max('version_number');
            if ((int) $item->version_number !== (int) $latestVersion) {
                throw ValidationException::withMessages([
                    'response_status' => 'Respons hanya dapat dikirim untuk versi validasi terbaru.',
                ]);
            }

            if (DB::table('supervision_student_responses')->where('supervision_validation_id', $item->id)->exists()) {
                throw ValidationException::withMessages([
                    'response_status' => 'Validasi ini sudah dijawab oleh perwakilan kelompok.',
                ]);
            }

            DB::table('supervision_student_responses')->insert([
                'supervision_validation_id' => $item->id,
                'student_id' => $student->id,
                'response_status' => $validated['response_status'],
                'responded_at' => now(),
                'notes' => $validated['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $newStatus = $validated['response_status'] === 'confirmed' ? 'student_confirmed' : 'discrepancy_reported';
            DB::table('supervision_validations')->where('id', $item->id)->update([
                'status' => $newStatus,
                'updated_at' => now(),
            ]);

            if ($validated['response_status'] === 'discrepancy_reported') {
                DB::table('supervision_discrepancies')->insert([
                    'supervision_validation_id' => $item->id,
                    'reported_by' => $student->id,
                    'description' => $validated['notes'],
                    'status' => 'open',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $memberIds = DB::table('project_assignment_members')
                ->where('project_assignment_id', $item->project_assignment_id)
                ->pluck('student_id');
            foreach ($memberIds as $memberId) {
                DB::table('notifications')->insert([
                    'user_id' => $memberId,
                    'type' => 'supervision_response',
                    'title' => 'Respons validasi supervisi dicatat',
                    'message' => 'Perwakilan kelompok telah mengirim respons untuk validasi supervisi.',
                    'data' => json_encode(['validation_id' => $item->id]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('activity_logs')->insert([
                'user_id' => $student->id,
                'action' => 'responded',
                'module' => 'supervision',
                'description' => "Responded to supervision validation {$item->id}.",
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);
        });

        return back()->with('status', 'Respons validasi berhasil dikirim.');
    }
}
