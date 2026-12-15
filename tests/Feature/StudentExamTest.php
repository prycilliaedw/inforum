<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentExamTest extends TestCase
{
    public function test_project_member_can_register_group_for_exam_and_other_students_cannot(): void
    {
        $student = $this->makeUser('student', 'student.one');
        $teammate = $this->makeUser('student', 'student.two');
        $outsider = $this->makeUser('student', 'student.outside');
        $projectId = $this->createProject($student, $teammate);

        $this->actingAs($student)
            ->get(route('student.exams.index'))
            ->assertOk()
            ->assertSee('Projekt mahasiswa')
            ->assertSee('Ajukan registrasi ujian');

        $this->post(route('student.exams.registrations.store'), [
            'project_assignment_id' => $projectId,
            'exam_type' => 'proposal_seminar',
        ])->assertRedirect(route('student.exams.index'));

        $this->assertDatabaseHas('exam_registrations', [
            'project_assignment_id' => $projectId,
            'exam_type' => 'proposal_seminar',
            'documents_status' => 'pending',
        ]);
        $this->assertSame(2, DB::table('notifications')
            ->whereIn('user_id', [$student->id, $teammate->id])
            ->where('type', 'exam_registration')
            ->count());

        $this->from(route('student.exams.index'))
            ->actingAs($outsider)
            ->post(route('student.exams.registrations.store'), [
                'project_assignment_id' => $projectId,
                'exam_type' => 'thesis_defense',
            ])
            ->assertSessionHasErrors('project_assignment_id');

        $this->assertDatabaseCount('exam_registrations', 1);
    }

    private function createProject(User $leader, User $member): int
    {
        $periodId = DB::table('academic_periods')->insertGetId([
            'name' => '2026/2027 Ganjil',
            'starts_on' => '2026-08-01',
            'ends_on' => '2027-01-31',
            'is_active' => true,
        ]);
        $typeId = DB::table('project_types')->insertGetId([
            'code' => 'CAPSTONE',
            'name' => 'Capstone',
            'min_members' => 1,
            'max_members' => 5,
            'is_active' => true,
        ]);
        $projectId = DB::table('project_assignments')->insertGetId([
            'project_type_id' => $typeId,
            'academic_period_id' => $periodId,
            'title' => 'Projekt mahasiswa',
            'project_mode' => 'group',
            'status' => 'active',
        ]);
        foreach ([$leader, $member] as $index => $user) {
            DB::table('project_assignment_members')->insert([
                'project_assignment_id' => $projectId,
                'student_id' => $user->id,
                'member_role' => $index === 0 ? 'leader' : 'member',
            ]);
        }

        return $projectId;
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
