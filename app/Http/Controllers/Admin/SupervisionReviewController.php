<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupervisionReviewController extends Controller
{
    public function index(Request $request, DashboardDataService $dashboard): View
    {
        $latestVersions = DB::table('supervision_validations')
            ->select('supervision_record_id', DB::raw('MAX(version_number) as version_number'))
            ->groupBy('supervision_record_id');
        $latestReviewIds = DB::table('supervision_admin_reviews')
            ->select('supervision_validation_id', DB::raw('MAX(id) as latest_id'))
            ->groupBy('supervision_validation_id');
        $latestReviews = DB::table('supervision_admin_reviews as review')
            ->joinSub($latestReviewIds, 'latest_review', 'latest_review.latest_id', '=', 'review.id')
            ->select('review.*');
        $memberNamesSelection = DB::connection()->getDriverName() === 'sqlite'
            ? "GROUP_CONCAT(student.name, ', ') as student_names"
            : "GROUP_CONCAT(student.name ORDER BY student.name SEPARATOR ', ') as student_names";
        $projectMembers = DB::table('project_assignment_members as member')
            ->join('users as student', 'student.id', '=', 'member.student_id')
            ->select('member.project_assignment_id', DB::raw($memberNamesSelection))
            ->groupBy('member.project_assignment_id');

        $validations = DB::table('supervision_validations as validation')
            ->joinSub($latestVersions, 'latest_version', function ($join): void {
                $join->on('latest_version.supervision_record_id', '=', 'validation.supervision_record_id')
                    ->on('latest_version.version_number', '=', 'validation.version_number');
            })
            ->join('supervision_records as record', 'record.id', '=', 'validation.supervision_record_id')
            ->join('project_assignments as project', 'project.id', '=', 'record.project_assignment_id')
            ->leftJoinSub($projectMembers, 'members', 'members.project_assignment_id', '=', 'project.id')
            ->join('users as lecturer', 'lecturer.id', '=', 'record.lecturer_id')
            ->leftJoin('supervision_student_responses as response', 'response.supervision_validation_id', '=', 'validation.id')
            ->leftJoinSub($latestReviews, 'review', 'review.supervision_validation_id', '=', 'validation.id')
            ->select(
                'validation.id as validation_id',
                'validation.version_number',
                'validation.status as validation_status',
                'validation.validated_at',
                'validation.notes as validation_notes',
                'record.id as record_id',
                'record.supervised_at',
                'project.title as project_title',
                'members.student_names',
                'lecturer.name as lecturer_name',
                'response.response_status',
                'response.notes as response_notes',
                'review.id as review_id',
                'review.status as review_status',
                'review.notes as review_notes',
                'review.reviewed_at'
            )
            ->orderByDesc('validation.validated_at')
            ->paginate(15, ['*'], 'validations_page')
            ->withQueryString();

        $latestDiscrepancyIds = DB::table('supervision_discrepancies')
            ->select('supervision_validation_id', DB::raw('MAX(id) as latest_id'))
            ->groupBy('supervision_validation_id');
        $discrepancies = DB::table('supervision_discrepancies as discrepancy')
            ->joinSub($latestDiscrepancyIds, 'latest_discrepancy', 'latest_discrepancy.latest_id', '=', 'discrepancy.id')
            ->join('supervision_validations as validation', 'validation.id', '=', 'discrepancy.supervision_validation_id')
            ->join('supervision_records as record', 'record.id', '=', 'validation.supervision_record_id')
            ->join('project_assignments as project', 'project.id', '=', 'record.project_assignment_id')
            ->join('users as student', 'student.id', '=', 'discrepancy.reported_by')
            ->select('discrepancy.id', 'discrepancy.status', 'discrepancy.description', 'discrepancy.resolved_at', 'validation.version_number', 'project.title as project_title', 'student.name as student_name')
            ->orderByDesc('discrepancy.created_at')
            ->paginate(15, ['*'], 'discrepancies_page')
            ->withQueryString();

        return view('admin.supervision-reviews.index', array_merge(
            $dashboard->pageShell($request->user(), 'Pemeriksaan catatan bimbingan', 'Periksa kelengkapan catatan. Dosen dan mahasiswa tetap menentukan isi bimbingan.'),
            ['validations' => $validations, 'discrepancies' => $discrepancies]
        ));
    }

    public function update(int $validation, Request $request): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'complete', 'incomplete'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        if ($data['status'] === 'incomplete' && blank($data['notes'] ?? null)) {
            throw ValidationException::withMessages([
                'notes' => 'Catatan wajib diberikan saat kelengkapan administrasi belum terpenuhi.',
            ]);
        }

        /** @var User $admin */
        $admin = $request->user();
        DB::transaction(function () use ($validation, $data, $admin): void {
            $item = DB::table('supervision_validations')
                ->where('id', $validation)
                ->lockForUpdate()
                ->firstOrFail();
            $latestVersion = DB::table('supervision_validations')
                ->where('supervision_record_id', $item->supervision_record_id)
                ->max('version_number');
            if ((int) $item->version_number !== (int) $latestVersion) {
                throw ValidationException::withMessages([
                    'status' => 'Review hanya dapat diperbarui pada versi validasi terbaru.',
                ]);
            }

            $review = DB::table('supervision_admin_reviews')
                ->where('supervision_validation_id', $item->id)
                ->where('admin_id', $admin->id)
                ->orderByDesc('id')
                ->first();
            $values = [
                'status' => $data['status'],
                'reviewed_at' => $data['status'] === 'pending' ? null : now(),
                'notes' => $data['notes'] ?? null,
                'updated_at' => now(),
            ];
            if ($review === null) {
                DB::table('supervision_admin_reviews')->insert(array_merge($values, [
                    'supervision_validation_id' => $item->id,
                    'admin_id' => $admin->id,
                    'created_at' => now(),
                ]));
            } else {
                DB::table('supervision_admin_reviews')->where('id', $review->id)->update($values);
            }

            DB::table('activity_logs')->insert([
                'user_id' => $admin->id,
                'action' => 'reviewed',
                'module' => 'supervision_admin_reviews',
                'description' => "Updated administrative completeness review for validation {$item->id} to {$data['status']}.",
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('admin.supervision-reviews.index')->with('status', 'Review administrasi berhasil diperbarui.');
    }
}
