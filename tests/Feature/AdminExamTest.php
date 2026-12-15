<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminExamTest extends TestCase
{
    public function test_admin_checks_documents_before_scheduling_and_notifies_project_members(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        [$projectId, $students] = $this->createProject();

        $this->actingAs($admin)
            ->post(route('admin.exams.registrations.store'), [
                'project_assignment_id' => $projectId,
                'exam_type' => 'proposal_seminar',
            ])
            ->assertRedirect(route('admin.exams.index'));
        $registrationId = (int) DB::table('exam_registrations')->value('id');
        $this->assertDatabaseHas('exam_registrations', [
            'id' => $registrationId,
            'documents_status' => 'pending',
        ]);

        $roomId = $this->createRoom();
        $this->from(route('admin.exams.index'))
            ->post(route('admin.exams.schedules.store', $registrationId), [
                'start_at' => '2026-12-20T10:00',
                'end_at' => '2026-12-20T12:00',
                'room_id' => $roomId,
            ])
            ->assertSessionHasErrors('registration');
        $this->assertDatabaseCount('exam_schedules', 0);

        $this->patch(route('admin.exams.documents.update', $registrationId), [
            'documents_status' => 'complete',
        ])->assertRedirect(route('admin.exams.index'));

        $this->post(route('admin.exams.schedules.store', $registrationId), [
            'start_at' => '2026-12-20T10:00',
            'end_at' => '2026-12-20T12:00',
            'room_id' => $roomId,
        ])->assertRedirect(route('admin.exams.index'));

        $scheduleId = (int) DB::table('exam_schedules')->value('id');
        $this->assertDatabaseCount('exam_participants', 2);
        $this->assertDatabaseHas('room_reservations', [
            'exam_schedule_id' => $scheduleId,
            'room_id' => $roomId,
            'status' => 'reserved',
        ]);
        foreach ($students as $student) {
            $this->assertDatabaseHas('notifications', [
                'user_id' => $student->id,
                'type' => 'exam_schedule',
            ]);
        }
        $this->get(route('admin.exams.index'))->assertOk()->assertSee('Projekt ujian')->assertSee('R-201');

        $this->patch(route('admin.exams.schedules.cancel', $scheduleId))
            ->assertRedirect(route('admin.exams.index'));
        $this->assertDatabaseHas('exam_schedules', ['id' => $scheduleId, 'status' => 'cancelled']);
        $this->assertDatabaseHas('room_reservations', ['exam_schedule_id' => $scheduleId, 'status' => 'cancelled']);
    }

    public function test_room_conflicts_and_duplicate_exam_registrations_are_rejected(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        [$projectId] = $this->createProject();
        $this->actingAs($admin);

        $this->post(route('admin.exams.registrations.store'), [
            'project_assignment_id' => $projectId,
            'exam_type' => 'proposal_seminar',
        ])->assertRedirect();
        $registrationId = (int) DB::table('exam_registrations')->value('id');

        $this->from(route('admin.exams.index'))
            ->post(route('admin.exams.registrations.store'), [
                'project_assignment_id' => $projectId,
                'exam_type' => 'proposal_seminar',
            ])
            ->assertSessionHasErrors('exam_type');

        $roomId = $this->createRoom();
        DB::table('exam_registrations')->where('id', $registrationId)->update(['documents_status' => 'complete']);
        $this->createClassReservation($roomId, $admin);

        $this->from(route('admin.exams.index'))
            ->post(route('admin.exams.schedules.store', $registrationId), [
                'start_at' => '2026-12-20T10:30',
                'end_at' => '2026-12-20T11:30',
                'room_id' => $roomId,
            ])
            ->assertSessionHasErrors('room_id');

        $this->assertDatabaseCount('exam_schedules', 0);
    }

    public function test_lecturer_cannot_access_admin_exam_operations(): void
    {
        $lecturer = $this->makeUser('lecturer', 'lecturerone');

        $this->actingAs($lecturer)
            ->get(route('admin.exams.index'))
            ->assertForbidden();
    }

    private function createProject(): array
    {
        $students = [
            $this->makeUser('student', 'student.one'),
            $this->makeUser('student', 'student.two'),
        ];
        $periodId = DB::table('academic_periods')->insertGetId([
            'name' => '2026/2027 Ganjil',
            'starts_on' => '2026-08-01',
            'ends_on' => '2027-01-31',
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
            'title' => 'Projekt ujian',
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

        return [$projectId, $students];
    }

    private function createClassReservation(int $roomId, User $admin): void
    {
        $periodId = (int) DB::table('academic_periods')->value('id');
        $cohortId = DB::table('cohorts')->insertGetId([
            'year' => 2026,
            'name' => 'Cohort A',
            'is_active' => true,
        ]);
        $sectionId = DB::table('class_sections')->insertGetId([
            'cohort_id' => $cohortId,
            'name' => 'A',
        ]);
        $courseId = DB::table('courses')->insertGetId([
            'code' => 'IN101',
            'name' => 'Web Programming',
            'credits' => 3,
            'is_active' => true,
        ]);
        $offeringId = DB::table('course_offerings')->insertGetId([
            'course_id' => $courseId,
            'academic_period_id' => $periodId,
            'class_section_id' => $sectionId,
            'status' => 'active',
        ]);
        $lecturer = $this->makeUser('lecturer', 'lecturer.schedule');
        $instructorId = DB::table('course_instructors')->insertGetId([
            'course_offering_id' => $offeringId,
            'lecturer_id' => $lecturer->id,
            'teaching_period' => 'full_semester',
        ]);
        $student = $this->makeUser('student', 'student.schedule');
        $committeeId = DB::table('class_committees')->insertGetId([
            'class_section_id' => $sectionId,
            'academic_period_id' => $periodId,
            'student_id' => $student->id,
            'is_active' => true,
        ]);
        $seriesId = DB::table('class_schedule_series')->insertGetId([
            'course_offering_id' => $offeringId,
            'course_instructor_id' => $instructorId,
            'class_committee_id' => $committeeId,
            'created_by' => $admin->id,
            'session_type' => 'regular',
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'valid_from' => '2026-12-20',
            'valid_until' => '2026-12-20',
            'recurrence_type' => 'weekly',
            'is_active' => true,
        ]);
        $occurrenceId = DB::table('class_schedule_occurrences')->insertGetId([
            'class_schedule_series_id' => $seriesId,
            'start_at' => '2026-12-20 10:00:00',
            'end_at' => '2026-12-20 12:00:00',
            'status' => 'scheduled',
        ]);
        DB::table('room_reservations')->insert([
            'room_id' => $roomId,
            'class_schedule_occurrence_id' => $occurrenceId,
            'created_by' => $admin->id,
            'status' => 'reserved',
        ]);
    }

    private function createRoom(): int
    {
        return DB::table('rooms')->insertGetId([
            'code' => 'R-201',
            'name' => 'Room 201',
            'room_type' => 'defense_room',
            'capacity' => 20,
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
