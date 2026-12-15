<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupervisionWorkflowTest extends TestCase
{
    public function test_lecturer_can_validate_only_supervision_records_assigned_to_them(): void
    {
        [$lecturer, $otherLecturer, $students, $project, $record] = $this->createProjectSupervision();

        $this->actingAs($lecturer)
            ->get(route('lecturer.supervision.index'))
            ->assertOk()
            ->assertSee('Group project');

        $this->post(route('lecturer.supervision.validations.store', $record), ['notes' => 'Scope and progress reviewed.'])
            ->assertRedirect();

        $this->assertDatabaseHas('supervision_validations', [
            'supervision_record_id' => $record,
            'lecturer_id' => $lecturer->id,
            'version_number' => 1,
        ]);

        $this->actingAs($otherLecturer)
            ->post(route('lecturer.supervision.validations.store', $record), ['notes' => 'Unauthorized.'])
            ->assertNotFound();
    }

    public function test_group_member_can_respond_once_to_latest_version_and_response_notifies_members(): void
    {
        [$lecturer, , $students, $project, $record] = $this->createProjectSupervision();
        $firstId = $this->createValidation($record, $lecturer, 1);
        $latestId = $this->createValidation($record, $lecturer, 2);

        $this->actingAs($students[0])
            ->get(route('student.supervision.index'))
            ->assertOk()
            ->assertSee('Validation version 2')
            ->assertSee('Kirim respons');

        $this->post(route('student.supervision.respond', $firstId), [
            'response_status' => 'confirmed',
        ])->assertSessionHasErrors('response_status');

        $this->post(route('student.supervision.respond', $latestId), [
            'response_status' => 'confirmed',
        ])->assertRedirect();

        $this->assertDatabaseHas('supervision_student_responses', [
            'supervision_validation_id' => $latestId,
            'student_id' => $students[0]->id,
            'response_status' => 'confirmed',
        ]);
        $this->assertSame(2, DB::table('notifications')->whereIn('user_id', [
            $students[0]->id,
            $students[1]->id,
        ])->where('type', 'supervision_response')->count());

        $this->actingAs($students[1])
            ->get(route('student.supervision.index'))
            ->assertOk()
            ->assertSee('Sudah direspons oleh student.one.');

        $this->post(route('student.supervision.respond', $latestId), [
            'response_status' => 'confirmed',
        ])->assertSessionHasErrors('response_status');
    }

    public function test_student_cannot_respond_to_a_project_they_do_not_belong_to(): void
    {
        [$lecturer, , , , $record] = $this->createProjectSupervision();
        $validationId = $this->createValidation($record, $lecturer, 1);
        $outsider = $this->makeUser('student', 'outsider');

        $this->actingAs($outsider)
            ->post(route('student.supervision.respond', $validationId), [
                'response_status' => 'confirmed',
            ])
            ->assertNotFound();
    }

    private function createProjectSupervision(): array
    {
        $lecturer = $this->makeUser('lecturer', 'lecturer.one');
        $otherLecturer = $this->makeUser('lecturer', 'lecturer.two');
        $students = [
            $this->makeUser('student', 'student.one'),
            $this->makeUser('student', 'student.two'),
        ];
        $periodId = DB::table('academic_periods')->insertGetId([
            'name' => '2026/2027 Ganjil',
            'starts_on' => '2026-08-01',
            'ends_on' => '2026-12-31',
            'is_active' => true,
        ]);
        $projectTypeId = DB::table('project_types')->insertGetId([
            'code' => 'capstone',
            'name' => 'Capstone',
            'min_members' => 1,
            'max_members' => 5,
            'is_active' => true,
        ]);
        $projectId = DB::table('project_assignments')->insertGetId([
            'project_type_id' => $projectTypeId,
            'academic_period_id' => $periodId,
            'title' => 'Group project',
            'project_mode' => 'group',
            'status' => 'active',
        ]);

        foreach ($students as $index => $student) {
            DB::table('project_assignment_members')->insert([
                'project_assignment_id' => $projectId,
                'student_id' => $student->id,
                'member_role' => $index === 0 ? 'leader' : 'member',
            ]);
        }

        $recordId = DB::table('supervision_records')->insertGetId([
            'project_assignment_id' => $projectId,
            'lecturer_id' => $lecturer->id,
            'supervised_at' => '2026-09-01 10:00:00',
            'notes' => 'Progress meeting.',
            'status' => 'completed',
        ]);

        return [$lecturer, $otherLecturer, $students, $projectId, $recordId];
    }

    private function createValidation(int $recordId, User $lecturer, int $version): int
    {
        return DB::table('supervision_validations')->insertGetId([
            'supervision_record_id' => $recordId,
            'lecturer_id' => $lecturer->id,
            'version_number' => $version,
            'status' => 'pending_student_response',
            'validated_at' => now(),
            'notes' => 'Validation version '.$version,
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
