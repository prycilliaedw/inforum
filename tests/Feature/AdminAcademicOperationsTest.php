<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminAcademicOperationsTest extends TestCase
{
    public function test_admin_can_create_course_offering_instructor_and_practical_offering(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        $lecturer = $this->makeUser('lecturer', 'lecturer.one');
        $academic = $this->academicFixture();

        $this->actingAs($admin)
            ->get(route('admin.academic-operations.index'))
            ->assertOk()
            ->assertSee('Mata kuliah per semester');

        $this->post(route('admin.academic-operations.course-offerings.store'), [
            'course_id' => $academic['course_id'],
            'academic_period_id' => $academic['period_id'],
            'class_section_id' => $academic['section_id'],
            'offering_code' => 'IN101-A',
        ])->assertRedirect(route('admin.academic-operations.index'));

        $offeringId = (int) DB::table('course_offerings')->value('id');
        $this->post(route('admin.academic-operations.course-instructors.store'), [
            'course_offering_id' => $offeringId,
            'lecturer_id' => $lecturer->id,
            'teaching_period' => 'full_semester',
        ])->assertRedirect(route('admin.academic-operations.index'));

        $this->post(route('admin.academic-operations.practical-offerings.store'), [
            'course_offering_id' => $offeringId,
            'name' => 'Practical Web',
            'code' => 'PRACT-IN101',
        ])->assertRedirect(route('admin.academic-operations.index'));

        $this->assertDatabaseHas('course_offerings', [
            'id' => $offeringId,
            'course_id' => $academic['course_id'],
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('course_instructors', [
            'course_offering_id' => $offeringId,
            'lecturer_id' => $lecturer->id,
            'teaching_period' => 'full_semester',
        ]);
        $this->assertDatabaseHas('practical_offerings', [
            'course_offering_id' => $offeringId,
            'name' => 'Practical Web',
        ]);

        $this->from(route('admin.academic-operations.index'))
            ->post(route('admin.academic-operations.course-offerings.store'), [
                'course_id' => $academic['course_id'],
                'academic_period_id' => $academic['period_id'],
                'class_section_id' => $academic['section_id'],
            ])
            ->assertSessionHasErrors('course_id');
    }

    public function test_committee_requires_a_student_record_and_matching_komti_assignment(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        $komti = $this->makeUser('student', 'mahasiswa.komti');
        $academic = $this->academicFixture();
        $this->addStudentRecord($komti, $academic);
        $this->addAssignment($komti, 'komti', $academic['period_id']);

        $this->actingAs($admin)
            ->post(route('admin.academic-operations.class-committees.store'), [
                'class_section_id' => $academic['section_id'],
                'academic_period_id' => $academic['period_id'],
                'student_id' => $komti->id,
                'starts_on' => '2026-01-05',
                'ends_on' => '2026-06-30',
            ])
            ->assertRedirect(route('admin.academic-operations.index'));

        $this->assertDatabaseHas('class_committees', [
            'class_section_id' => $academic['section_id'],
            'academic_period_id' => $academic['period_id'],
            'student_id' => $komti->id,
            'is_active' => true,
        ]);

        $outsider = $this->makeUser('student', 'student.outside');
        $this->from(route('admin.academic-operations.index'))
            ->post(route('admin.academic-operations.class-committees.store'), [
                'class_section_id' => $academic['section_id'],
                'academic_period_id' => $academic['period_id'],
                'student_id' => $outsider->id,
            ])
            ->assertSessionHasErrors('student_id');
    }

    public function test_practical_group_and_assistant_must_match_cohort_and_asdos_assignment(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        $asdos = $this->makeUser('student', 'mahasiswa.asdos');
        $academic = $this->academicFixture();
        $offeringId = DB::table('course_offerings')->insertGetId([
            'course_id' => $academic['course_id'],
            'academic_period_id' => $academic['period_id'],
            'class_section_id' => $academic['section_id'],
            'offering_code' => 'IN101-A',
            'status' => 'active',
        ]);
        $practicalId = DB::table('practical_offerings')->insertGetId([
            'course_offering_id' => $offeringId,
            'name' => 'Database Lab',
            'code' => 'DB-LAB',
        ]);
        $this->addAssignment($asdos, 'asdos', $academic['period_id']);

        $this->actingAs($admin)
            ->post(route('admin.academic-operations.practical-groups.store'), [
                'practical_offering_id' => $practicalId,
                'practical_group_id' => $academic['group_id'],
            ])
            ->assertRedirect(route('admin.academic-operations.index'));

        $this->post(route('admin.academic-operations.practical-assistants.store'), [
            'practical_offering_id' => $practicalId,
            'assistant_id' => $asdos->id,
        ])->assertRedirect(route('admin.academic-operations.index'));

        $this->assertDatabaseHas('practical_group_assignments', [
            'practical_offering_id' => $practicalId,
            'practical_group_id' => $academic['group_id'],
        ]);
        $this->assertDatabaseHas('practical_assistants', [
            'practical_offering_id' => $practicalId,
            'assistant_id' => $asdos->id,
        ]);

        $otherCohortId = DB::table('cohorts')->insertGetId([
            'year' => 2025,
            'name' => 'Cohort B',
            'is_active' => true,
        ]);
        $otherGroupId = DB::table('practical_groups')->insertGetId([
            'cohort_id' => $otherCohortId,
            'name' => 'B',
        ]);
        $this->from(route('admin.academic-operations.index'))
            ->post(route('admin.academic-operations.practical-groups.store'), [
                'practical_offering_id' => $practicalId,
                'practical_group_id' => $otherGroupId,
            ])
            ->assertSessionHasErrors('practical_group_id');
    }

    public function test_super_admin_cannot_use_admin_prodi_academic_operations(): void
    {
        $superAdmin = $this->makeUser('super_admin', 'superadmin');

        $this->actingAs($superAdmin)
            ->get(route('admin.academic-operations.index'))
            ->assertForbidden();
    }

    private function academicFixture(): array
    {
        $periodId = DB::table('academic_periods')->insertGetId([
            'name' => '2026/2027 Ganjil',
            'starts_on' => '2026-01-05',
            'ends_on' => '2026-06-30',
            'is_active' => true,
        ]);
        $cohortId = DB::table('cohorts')->insertGetId([
            'year' => 2026,
            'name' => 'Cohort A',
            'is_active' => true,
        ]);
        $sectionId = DB::table('class_sections')->insertGetId([
            'cohort_id' => $cohortId,
            'name' => 'A',
        ]);
        $groupId = DB::table('practical_groups')->insertGetId([
            'cohort_id' => $cohortId,
            'name' => 'A',
        ]);
        $courseId = DB::table('courses')->insertGetId([
            'code' => 'IN101',
            'name' => 'Web Programming',
            'credits' => 3,
            'is_active' => true,
        ]);

        return compact('periodId', 'cohortId', 'sectionId', 'groupId', 'courseId') + [
            'period_id' => $periodId,
            'section_id' => $sectionId,
            'group_id' => $groupId,
            'course_id' => $courseId,
        ];
    }

    private function addStudentRecord(User $student, array $academic): void
    {
        DB::table('student_academic_records')->insert([
            'student_id' => $student->id,
            'academic_period_id' => $academic['period_id'],
            'cohort_id' => $academic['cohortId'],
            'class_section_id' => $academic['section_id'],
            'practical_group_id' => $academic['group_id'],
            'semester' => 1,
            'status' => 'active',
        ]);
    }

    private function addAssignment(User $user, string $code, int $periodId): void
    {
        $assignmentTypeId = DB::table('assignment_types')->insertGetId([
            'code' => $code,
            'name' => ucfirst($code),
        ]);
        DB::table('user_assignments')->insert([
            'user_id' => $user->id,
            'assignment_type_id' => $assignmentTypeId,
            'academic_period_id' => $periodId,
            'is_active' => true,
        ]);
    }

    private function makeUser(string $roleName, string $username): User
    {
        $role = Role::query()->firstOrCreate(
            ['name' => $roleName],
            ['label' => ucfirst($roleName)]
        );

        return User::create([
            'role_id' => $role->id,
            'name' => $username,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => 'InitialPassword123!',
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }
}
