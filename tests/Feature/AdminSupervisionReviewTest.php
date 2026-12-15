<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminSupervisionReviewTest extends TestCase
{
    public function test_admin_records_administrative_completeness_without_overriding_supervision_decisions(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        [$validationId, $studentId] = $this->createValidation();

        $this->actingAs($admin)
            ->get(route('admin.supervision-reviews.index'))
            ->assertOk()
            ->assertSee('Project for review')
            ->assertSee('Reported difference');

        $this->from(route('admin.supervision-reviews.index'))
            ->put(route('admin.supervision-reviews.update', $validationId), [
                'status' => 'incomplete',
                'notes' => '',
            ])
            ->assertSessionHasErrors('notes');

        $this->put(route('admin.supervision-reviews.update', $validationId), [
            'status' => 'incomplete',
            'notes' => 'Administrative form is missing.',
        ])->assertRedirect(route('admin.supervision-reviews.index'));

        $this->assertDatabaseHas('supervision_admin_reviews', [
            'supervision_validation_id' => $validationId,
            'admin_id' => $admin->id,
            'status' => 'incomplete',
            'notes' => 'Administrative form is missing.',
        ]);
        $this->assertDatabaseHas('supervision_validations', [
            'id' => $validationId,
            'status' => 'discrepancy_reported',
        ]);
        $this->assertDatabaseHas('supervision_student_responses', [
            'supervision_validation_id' => $validationId,
            'student_id' => $studentId,
            'response_status' => 'discrepancy_reported',
        ]);
    }

    public function test_non_admin_roles_cannot_review_supervision_records(): void
    {
        $lecturer = $this->makeUser('lecturer', 'lecturerone');

        $this->actingAs($lecturer)
            ->get(route('admin.supervision-reviews.index'))
            ->assertForbidden();
    }

    private function createValidation(): array
    {
        $lecturer = $this->makeUser('lecturer', 'lecturerone');
        $student = $this->makeUser('student', 'studentone');
        $periodId = DB::table('academic_periods')->insertGetId([
            'name' => '2026/2027 Ganjil',
            'starts_on' => '2026-08-01',
            'ends_on' => '2026-12-31',
            'is_active' => true,
        ]);
        $projectTypeId = DB::table('project_types')->insertGetId([
            'code' => 'CAPSTONE',
            'name' => 'Capstone',
            'min_members' => 1,
            'max_members' => 5,
            'is_active' => true,
        ]);
        $projectId = DB::table('project_assignments')->insertGetId([
            'project_type_id' => $projectTypeId,
            'academic_period_id' => $periodId,
            'title' => 'Project for review',
            'project_mode' => 'individual',
            'status' => 'active',
        ]);
        DB::table('project_assignment_members')->insert([
            'project_assignment_id' => $projectId,
            'student_id' => $student->id,
            'member_role' => 'leader',
        ]);
        $recordId = DB::table('supervision_records')->insertGetId([
            'project_assignment_id' => $projectId,
            'lecturer_id' => $lecturer->id,
            'supervised_at' => '2026-09-01 10:00:00',
            'notes' => 'Supervisor meeting.',
            'status' => 'completed',
        ]);
        $validationId = DB::table('supervision_validations')->insertGetId([
            'supervision_record_id' => $recordId,
            'lecturer_id' => $lecturer->id,
            'version_number' => 1,
            'status' => 'discrepancy_reported',
            'validated_at' => now(),
            'notes' => 'Validated project progress.',
        ]);
        DB::table('supervision_student_responses')->insert([
            'supervision_validation_id' => $validationId,
            'student_id' => $student->id,
            'response_status' => 'discrepancy_reported',
            'responded_at' => now(),
            'notes' => 'Reported difference',
        ]);
        DB::table('supervision_discrepancies')->insert([
            'supervision_validation_id' => $validationId,
            'reported_by' => $student->id,
            'description' => 'Reported difference',
            'status' => 'open',
        ]);

        return [$validationId, $student->id];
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
