<?php

namespace App\Http\Controllers\Admin;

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

class AcademicOperationsController extends Controller
{
    public function index(Request $request, DashboardDataService $dashboard): View
    {
        return view('admin.academic-operations.index', array_merge(
            $dashboard->pageShell($request->user(), 'Kuliah dan praktikum', 'Atur mata kuliah, dosen pengajar, kelas, dan jadwal praktikum.'),
            [
                'offerings' => $this->offerings()->orderByDesc('period.starts_on')->paginate(10, ['*'], 'offerings_page'),
                'instructors' => $this->instructors()->orderBy('course.code')->paginate(10, ['*'], 'instructors_page'),
                'committees' => $this->committees()->orderByDesc('period.starts_on')->paginate(10, ['*'], 'committees_page'),
                'practicals' => $this->practicalOfferings()->orderBy('course.code')->paginate(10, ['*'], 'practicals_page'),
                'groupAssignments' => $this->groupAssignments()->orderBy('course.code')->paginate(10, ['*'], 'groups_page'),
                'assistants' => $this->assistants()->orderBy('course.code')->paginate(10, ['*'], 'assistants_page'),
                'courses' => DB::table('courses')->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
                'periods' => DB::table('academic_periods')->orderByDesc('starts_on')->get(['id', 'name']),
                'sections' => DB::table('class_sections as section')
                    ->join('cohorts as cohort', 'cohort.id', '=', 'section.cohort_id')
                    ->orderBy('cohort.year')
                    ->orderBy('section.name')
                    ->get(['section.id', 'section.name', 'cohort.name as cohort_name']),
                'lecturers' => $this->roleUsers('lecturer'),
                'students' => $this->roleUsers('student'),
                'practicalGroups' => DB::table('practical_groups as practical_group')
                    ->join('cohorts as cohort', 'cohort.id', '=', 'practical_group.cohort_id')
                    ->orderBy('cohort.year')
                    ->orderBy('practical_group.name')
                    ->get(['practical_group.id', 'practical_group.name', 'cohort.name as cohort_name']),
                'practicalOptions' => $this->practicalOfferingOptions(),
                'offeringOptions' => $this->offeringOptions(),
                'asdos' => $this->assignmentUsers('asdos'),
            ]
        ));
    }

    public function storeOffering(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'class_section_id' => ['nullable', 'integer', 'exists:class_sections,id'],
            'offering_code' => ['nullable', 'string', 'max:50'],
        ]);
        if (! DB::table('courses')->where('id', $data['course_id'])->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['course_id' => 'Pilih mata kuliah yang masih aktif.']);
        }

        $duplicate = DB::table('course_offerings')
            ->where('course_id', $data['course_id'])
            ->where('academic_period_id', $data['academic_period_id'])
            ->when(
                empty($data['class_section_id']),
                fn (Builder $query) => $query->whereNull('class_section_id'),
                fn (Builder $query) => $query->where('class_section_id', $data['class_section_id'])
            )
            ->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['course_id' => 'Penawaran mata kuliah yang sama untuk kelas dan periode ini sudah ada.']);
        }

        $id = DB::transaction(function () use ($data, $request): int {
            $id = DB::table('course_offerings')->insertGetId(array_merge($data, [
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]));
            $this->logActivity($request->user(), 'created', 'course_offerings', "Created course offering {$id}.");

            return $id;
        });

        return $this->success("Penawaran mata kuliah #{$id} berhasil dibuat.");
    }

    public function storeInstructor(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_offering_id' => ['required', 'integer', 'exists:course_offerings,id'],
            'lecturer_id' => ['required', 'integer', 'exists:users,id'],
            'teaching_period' => ['required', Rule::in(['pre_midterm', 'post_midterm', 'full_semester'])],
        ]);
        $lecturer = DB::table('users as user')
            ->join('roles as role', 'role.id', '=', 'user.role_id')
            ->where('user.id', $data['lecturer_id'])
            ->where('role.name', 'lecturer')
            ->where('user.is_active', true)
            ->exists();
        if (! $lecturer) {
            throw ValidationException::withMessages(['lecturer_id' => 'Pilih akun dosen yang aktif.']);
        }
        if (! DB::table('course_offerings')->where('id', $data['course_offering_id'])->where('status', 'active')->exists()) {
            throw ValidationException::withMessages(['course_offering_id' => 'Dosen hanya dapat ditambahkan ke penawaran aktif.']);
        }
        if (DB::table('course_instructors')
            ->where('course_offering_id', $data['course_offering_id'])
            ->where('lecturer_id', $data['lecturer_id'])
            ->where('teaching_period', $data['teaching_period'])
            ->exists()) {
            throw ValidationException::withMessages(['lecturer_id' => 'Dosen sudah terdaftar untuk periode pengajaran tersebut.']);
        }

        DB::transaction(function () use ($data, $request): void {
            $id = DB::table('course_instructors')->insertGetId(array_merge($data, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
            $this->logActivity($request->user(), 'assigned', 'course_instructors', "Assigned lecturer in teaching record {$id}.");
        });

        return $this->success('Dosen berhasil ditambahkan ke penawaran mata kuliah.');
    }

    public function storeCommittee(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'class_section_id' => ['required', 'integer', 'exists:class_sections,id'],
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'starts_on' => ['nullable', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ]);
        if (! DB::table('users as user')
            ->join('roles as role', 'role.id', '=', 'user.role_id')
            ->where('user.id', $data['student_id'])
            ->where('role.name', 'student')
            ->where('user.is_active', true)
            ->exists()) {
            throw ValidationException::withMessages(['student_id' => 'Anggota komite harus merupakan akun mahasiswa aktif.']);
        }
        $studentRecord = DB::table('student_academic_records')
            ->where('student_id', $data['student_id'])
            ->where('academic_period_id', $data['academic_period_id'])
            ->where('class_section_id', $data['class_section_id'])
            ->where('status', 'active')
            ->exists();
        if (! $studentRecord || ! $this->hasAssignment($data['student_id'], 'komti', $data['academic_period_id'])) {
            throw ValidationException::withMessages([
                'student_id' => 'Komti harus memiliki rekam akademik aktif dan penugasan Komti pada kelas serta periode yang dipilih.',
            ]);
        }
        $period = DB::table('academic_periods')->where('id', $data['academic_period_id'])->first();
        $startsBeforePeriod = isset($data['starts_on']) && $data['starts_on'] < $period->starts_on;
        $endsAfterPeriod = isset($data['ends_on']) && $data['ends_on'] > $period->ends_on;
        if ($startsBeforePeriod || $endsAfterPeriod) {
            throw ValidationException::withMessages(['starts_on' => 'Rentang tugas komite harus berada di dalam periode akademik.']);
        }
        if (DB::table('class_committees')
            ->where('class_section_id', $data['class_section_id'])
            ->where('academic_period_id', $data['academic_period_id'])
            ->where('student_id', $data['student_id'])
            ->exists()) {
            throw ValidationException::withMessages(['student_id' => 'Mahasiswa tersebut sudah tercatat pada komite kelas ini.']);
        }

        DB::transaction(function () use ($data, $request): void {
            $id = DB::table('class_committees')->insertGetId(array_merge($data, [
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
            $this->logActivity($request->user(), 'assigned', 'class_committees', "Created class committee assignment {$id}.");
        });

        return $this->success('Anggota komite kelas berhasil ditambahkan.');
    }

    public function storePracticalOffering(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_offering_id' => ['required', 'integer', 'exists:course_offerings,id'],
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:50'],
        ]);
        if (! DB::table('course_offerings')->where('id', $data['course_offering_id'])->where('status', 'active')->exists()) {
            throw ValidationException::withMessages(['course_offering_id' => 'Praktikum harus terkait dengan penawaran mata kuliah aktif.']);
        }
        if (DB::table('practical_offerings')->where('course_offering_id', $data['course_offering_id'])->where('name', $data['name'])->exists()) {
            throw ValidationException::withMessages(['name' => 'Nama praktikum sudah digunakan pada penawaran tersebut.']);
        }

        DB::transaction(function () use ($data, $request): void {
            $id = DB::table('practical_offerings')->insertGetId(array_merge($data, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
            $this->logActivity($request->user(), 'created', 'practical_offerings', "Created practical offering {$id}.");
        });

        return $this->success('Penawaran praktikum berhasil dibuat.');
    }

    public function storeGroupAssignment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'practical_offering_id' => ['required', 'integer', 'exists:practical_offerings,id'],
            'practical_group_id' => ['required', 'integer', 'exists:practical_groups,id'],
        ]);
        $offering = DB::table('practical_offerings as practical')
            ->join('course_offerings as offering', 'offering.id', '=', 'practical.course_offering_id')
            ->where('practical.id', $data['practical_offering_id'])
            ->where('offering.status', 'active')
            ->select('offering.class_section_id')
            ->first();
        if ($offering === null) {
            throw ValidationException::withMessages(['practical_offering_id' => 'Pilih penawaran praktikum yang masih aktif.']);
        }

        if ($offering->class_section_id !== null) {
            $sectionCohort = DB::table('class_sections')->where('id', $offering->class_section_id)->value('cohort_id');
            $groupCohort = DB::table('practical_groups')->where('id', $data['practical_group_id'])->value('cohort_id');
            if ((int) $sectionCohort !== (int) $groupCohort) {
                throw ValidationException::withMessages(['practical_group_id' => 'Kelompok praktikum harus berasal dari angkatan kelas penawaran mata kuliah.']);
            }
        }
        if (DB::table('practical_group_assignments')
            ->where('practical_offering_id', $data['practical_offering_id'])
            ->where('practical_group_id', $data['practical_group_id'])
            ->exists()) {
            throw ValidationException::withMessages(['practical_group_id' => 'Kelompok tersebut sudah ditambahkan ke praktikum ini.']);
        }

        DB::transaction(function () use ($data, $request): void {
            $id = DB::table('practical_group_assignments')->insertGetId(array_merge($data, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
            $this->logActivity($request->user(), 'assigned', 'practical_group_assignments', "Created practical group assignment {$id}.");
        });

        return $this->success('Kelompok berhasil ditambahkan ke praktikum.');
    }

    public function storeAssistant(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'practical_offering_id' => ['required', 'integer', 'exists:practical_offerings,id'],
            'assistant_id' => ['required', 'integer', 'exists:users,id'],
        ]);
        $practical = DB::table('practical_offerings as practical')
            ->join('course_offerings as offering', 'offering.id', '=', 'practical.course_offering_id')
            ->where('practical.id', $data['practical_offering_id'])
            ->where('offering.status', 'active')
            ->select('offering.academic_period_id')
            ->first();
        if ($practical === null || ! $this->hasAssignment($data['assistant_id'], 'asdos', $practical->academic_period_id)) {
            throw ValidationException::withMessages([
                'assistant_id' => 'Asisten harus memiliki penugasan Asdos aktif pada periode praktikum.',
            ]);
        }
        if (! DB::table('users as user')
            ->join('roles as role', 'role.id', '=', 'user.role_id')
            ->where('user.id', $data['assistant_id'])
            ->where('user.is_active', true)
            ->where('role.name', 'student')
            ->exists()) {
            throw ValidationException::withMessages(['assistant_id' => 'Asisten praktikum harus merupakan akun mahasiswa aktif.']);
        }
        if (DB::table('practical_assistants')
            ->where('practical_offering_id', $data['practical_offering_id'])
            ->where('assistant_id', $data['assistant_id'])
            ->exists()) {
            throw ValidationException::withMessages(['assistant_id' => 'Mahasiswa tersebut sudah terdaftar sebagai asisten pada praktikum ini.']);
        }

        DB::transaction(function () use ($data, $request): void {
            $id = DB::table('practical_assistants')->insertGetId(array_merge($data, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
            $this->logActivity($request->user(), 'assigned', 'practical_assistants', "Assigned practical assistant {$id}.");
        });

        return $this->success('Asisten praktikum berhasil ditambahkan.');
    }

    private function offerings(): Builder
    {
        return DB::table('course_offerings as offering')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('academic_periods as period', 'period.id', '=', 'offering.academic_period_id')
            ->leftJoin('class_sections as section', 'section.id', '=', 'offering.class_section_id')
            ->leftJoin('cohorts as cohort', 'cohort.id', '=', 'section.cohort_id')
            ->select('offering.id', 'offering.offering_code', 'offering.status', 'course.code as course_code', 'course.name as course_name', 'period.name as period_name', 'section.name as section_name', 'cohort.name as cohort_name');
    }

    private function instructors(): Builder
    {
        return DB::table('course_instructors as instructor')
            ->join('course_offerings as offering', 'offering.id', '=', 'instructor.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('academic_periods as period', 'period.id', '=', 'offering.academic_period_id')
            ->join('users as lecturer', 'lecturer.id', '=', 'instructor.lecturer_id')
            ->select('instructor.id', 'instructor.teaching_period', 'course.code as course_code', 'course.name as course_name', 'period.name as period_name', 'lecturer.name as lecturer_name', 'lecturer.username');
    }

    private function committees(): Builder
    {
        return DB::table('class_committees as committee')
            ->join('class_sections as section', 'section.id', '=', 'committee.class_section_id')
            ->join('cohorts as cohort', 'cohort.id', '=', 'section.cohort_id')
            ->join('academic_periods as period', 'period.id', '=', 'committee.academic_period_id')
            ->join('users as student', 'student.id', '=', 'committee.student_id')
            ->select('committee.id', 'committee.is_active', 'section.name as section_name', 'cohort.name as cohort_name', 'period.name as period_name', 'student.name as student_name', 'student.username');
    }

    private function practicalOfferings(): Builder
    {
        return DB::table('practical_offerings as practical')
            ->join('course_offerings as offering', 'offering.id', '=', 'practical.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('academic_periods as period', 'period.id', '=', 'offering.academic_period_id')
            ->select('practical.id', 'practical.name', 'practical.code', 'course.code as course_code', 'course.name as course_name', 'period.name as period_name');
    }

    private function groupAssignments(): Builder
    {
        return DB::table('practical_group_assignments as assignment')
            ->join('practical_offerings as practical', 'practical.id', '=', 'assignment.practical_offering_id')
            ->join('course_offerings as offering', 'offering.id', '=', 'practical.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('practical_groups as practical_group', 'practical_group.id', '=', 'assignment.practical_group_id')
            ->join('cohorts as cohort', 'cohort.id', '=', 'practical_group.cohort_id')
            ->select('assignment.id', 'practical.name as practical_name', 'course.code as course_code', 'practical_group.name as group_name', 'cohort.name as cohort_name');
    }

    private function assistants(): Builder
    {
        return DB::table('practical_assistants as assistant')
            ->join('practical_offerings as practical', 'practical.id', '=', 'assistant.practical_offering_id')
            ->join('course_offerings as offering', 'offering.id', '=', 'practical.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('users as student', 'student.id', '=', 'assistant.assistant_id')
            ->select('assistant.id', 'practical.name as practical_name', 'course.code as course_code', 'student.name as student_name', 'student.username');
    }

    private function roleUsers(string $roleName): object
    {
        return DB::table('users as user')
            ->join('roles as role', 'role.id', '=', 'user.role_id')
            ->where('role.name', $roleName)
            ->where('user.is_active', true)
            ->orderBy('user.name')
            ->get(['user.id', 'user.name', 'user.username']);
    }

    private function offeringOptions(): object
    {
        return DB::table('course_offerings as offering')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('academic_periods as period', 'period.id', '=', 'offering.academic_period_id')
            ->where('offering.status', 'active')
            ->orderByDesc('period.starts_on')
            ->get(['offering.id', 'course.code', 'course.name as course_name', 'period.name as period_name']);
    }

    private function practicalOfferingOptions(): object
    {
        return DB::table('practical_offerings as practical')
            ->join('course_offerings as offering', 'offering.id', '=', 'practical.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->where('offering.status', 'active')
            ->orderBy('course.code')
            ->get(['practical.id', 'practical.name', 'course.code as course_code']);
    }

    private function assignmentUsers(string $assignmentCode): object
    {
        return DB::table('user_assignments as assignment')
            ->join('assignment_types as type', 'type.id', '=', 'assignment.assignment_type_id')
            ->join('users as user', 'user.id', '=', 'assignment.user_id')
            ->join('roles as role', 'role.id', '=', 'user.role_id')
            ->leftJoin('academic_periods as period', 'period.id', '=', 'assignment.academic_period_id')
            ->where('type.code', $assignmentCode)
            ->where('role.name', 'student')
            ->where('user.is_active', true)
            ->where('assignment.is_active', true)
            ->orderBy('user.name')
            ->get(['user.id', 'user.name', 'user.username', 'assignment.academic_period_id', 'period.name as period_name']);
    }

    private function hasAssignment(int $userId, string $assignmentCode, int $periodId): bool
    {
        return DB::table('user_assignments as assignment')
            ->join('assignment_types as type', 'type.id', '=', 'assignment.assignment_type_id')
            ->where('assignment.user_id', $userId)
            ->where('type.code', $assignmentCode)
            ->where('assignment.is_active', true)
            ->where(function (Builder $query) use ($periodId): void {
                $query->where('assignment.academic_period_id', $periodId)
                    ->orWhereNull('assignment.academic_period_id');
            })
            ->exists();
    }

    private function success(string $message): RedirectResponse
    {
        return redirect()->route('admin.academic-operations.index')->with('status', $message);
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
