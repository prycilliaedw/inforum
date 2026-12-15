<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminScheduleTest extends TestCase
{
    public function test_admin_can_create_weekly_class_sessions_reserve_rooms_and_cancel_a_session(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        $periodId = $this->createPeriod();
        $class = $this->createClassFixture($periodId, 'A');
        $roomId = $this->createRoom();

        $this->actingAs($admin)
            ->get(route('admin.schedules.create', 'class'))
            ->assertOk()
            ->assertSee('Jadwal kelas berulang')
            ->assertSee('IN-A101');

        $this->post(route('admin.schedules.store', 'class'), [
            'course_instructor_id' => $class['instructor_id'],
            'class_committee_id' => $class['committee_id'],
            'session_type' => 'regular',
            'days_of_week' => ['monday', 'wednesday'],
            'start_time' => '09:00',
            'end_time' => '10:00',
            'valid_from' => '2026-01-05',
            'valid_until' => '2026-01-14',
            'room_id' => $roomId,
            'notes' => 'Weekly class',
        ])->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('status', 'Jadwal berhasil dibuat dengan 4 sesi.');

        $this->assertDatabaseCount('class_schedule_series', 1);
        $this->assertDatabaseCount('class_schedule_occurrences', 4);
        $this->assertDatabaseCount('room_reservations', 4);
        $this->get(route('admin.schedules.index'))->assertOk()->assertSee('IN-A101')->assertSee('R-101');

        $occurrence = DB::table('class_schedule_occurrences')->orderBy('start_at')->first();
        $this->patch(route('admin.schedules.cancel', ['type' => 'class', 'occurrence' => $occurrence->id]))
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseHas('class_schedule_occurrences', ['id' => $occurrence->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('room_reservations', [
            'class_schedule_occurrence_id' => $occurrence->id,
            'status' => 'cancelled',
        ]);
        $this->assertDatabaseHas('class_schedule_histories', [
            'class_schedule_occurrence_id' => $occurrence->id,
            'changed_by' => $admin->id,
        ]);
    }

    public function test_room_conflicts_across_practical_sessions_prevent_class_schedule_creation(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        $periodId = $this->createPeriod();
        $class = $this->createClassFixture($periodId, 'A');
        $practical = $this->createPracticalFixture($class['offering_id'], 'A');
        $roomId = $this->createRoom();
        $seriesId = DB::table('practical_schedule_series')->insertGetId([
            'practical_offering_id' => $practical['offering_id'],
            'practical_group_assignment_id' => $practical['group_assignment_id'],
            'practical_assistant_id' => $practical['assistant_id'],
            'created_by' => $admin->id,
            'session_type' => 'regular',
            'days_of_week' => json_encode(['monday']),
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'valid_from' => '2026-01-05',
            'valid_until' => '2026-01-14',
            'recurrence_type' => 'weekly',
            'is_active' => true,
        ]);
        $occurrenceId = DB::table('practical_schedule_occurrences')->insertGetId([
            'practical_schedule_series_id' => $seriesId,
            'start_at' => '2026-01-05 09:00:00',
            'end_at' => '2026-01-05 10:00:00',
            'status' => 'scheduled',
        ]);
        DB::table('room_reservations')->insert([
            'room_id' => $roomId,
            'practical_schedule_occurrence_id' => $occurrenceId,
            'created_by' => $admin->id,
            'status' => 'reserved',
        ]);

        $this->from(route('admin.schedules.create', 'class'))
            ->actingAs($admin)
            ->post(route('admin.schedules.store', 'class'), [
                'course_instructor_id' => $class['instructor_id'],
                'class_committee_id' => $class['committee_id'],
                'session_type' => 'regular',
                'days_of_week' => ['monday'],
                'start_time' => '09:30',
                'end_time' => '10:30',
                'valid_from' => '2026-01-05',
                'valid_until' => '2026-01-05',
                'room_id' => $roomId,
            ])
            ->assertSessionHasErrors('room_id');

        $this->assertDatabaseCount('class_schedule_series', 0);
        $this->assertDatabaseCount('class_schedule_occurrences', 0);
    }

    public function test_exam_room_reservations_also_block_overlapping_class_sessions(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        $periodId = $this->createPeriod();
        $class = $this->createClassFixture($periodId, 'A');
        $roomId = $this->createRoom();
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
            'title' => 'Exam project',
            'project_mode' => 'individual',
            'status' => 'active',
        ]);
        $registrationId = DB::table('exam_registrations')->insertGetId([
            'project_assignment_id' => $projectId,
            'exam_type' => 'proposal_seminar',
            'documents_status' => 'pending',
        ]);
        $examId = DB::table('exam_schedules')->insertGetId([
            'exam_registration_id' => $registrationId,
            'start_at' => '2026-01-07 09:00:00',
            'end_at' => '2026-01-07 10:00:00',
            'status' => 'scheduled',
            'created_by' => $admin->id,
        ]);
        DB::table('room_reservations')->insert([
            'room_id' => $roomId,
            'exam_schedule_id' => $examId,
            'created_by' => $admin->id,
            'status' => 'reserved',
        ]);

        $this->from(route('admin.schedules.create', 'class'))
            ->actingAs($admin)
            ->post(route('admin.schedules.store', 'class'), [
                'course_instructor_id' => $class['instructor_id'],
                'class_committee_id' => $class['committee_id'],
                'session_type' => 'regular',
                'days_of_week' => ['wednesday'],
                'start_time' => '09:30',
                'end_time' => '10:30',
                'valid_from' => '2026-01-07',
                'valid_until' => '2026-01-07',
                'room_id' => $roomId,
            ])
            ->assertSessionHasErrors('room_id');

        $this->assertDatabaseCount('class_schedule_series', 0);
    }

    public function test_practical_schedule_rejects_assistant_and_group_from_different_offerings(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        $periodId = $this->createPeriod();
        $firstClass = $this->createClassFixture($periodId, 'A');
        $secondClass = $this->createClassFixture($periodId, 'B');
        $firstPractical = $this->createPracticalFixture($firstClass['offering_id'], 'A');
        $secondPractical = $this->createPracticalFixture($secondClass['offering_id'], 'B');

        $this->from(route('admin.schedules.create', 'practical'))
            ->actingAs($admin)
            ->post(route('admin.schedules.store', 'practical'), [
                'practical_assistant_id' => $firstPractical['assistant_id'],
                'practical_group_assignment_id' => $secondPractical['group_assignment_id'],
                'session_type' => 'regular',
                'days_of_week' => ['monday'],
                'start_time' => '09:00',
                'end_time' => '10:00',
                'valid_from' => '2026-01-05',
                'valid_until' => '2026-01-05',
            ])
            ->assertSessionHasErrors('practical_group_assignment_id');

        $this->assertDatabaseCount('practical_schedule_series', 0);
    }

    public function test_admin_can_create_practical_sessions_and_assign_a_room_afterward(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        $periodId = $this->createPeriod();
        $class = $this->createClassFixture($periodId, 'A');
        $practical = $this->createPracticalFixture($class['offering_id'], 'A');
        $roomId = $this->createRoom();

        $this->actingAs($admin)
            ->post(route('admin.schedules.store', 'practical'), [
                'practical_assistant_id' => $practical['assistant_id'],
                'practical_group_assignment_id' => $practical['group_assignment_id'],
                'session_type' => 'regular',
                'days_of_week' => ['tuesday'],
                'start_time' => '13:00',
                'end_time' => '15:00',
                'valid_from' => '2026-01-05',
                'valid_until' => '2026-01-14',
            ])
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('status', 'Jadwal berhasil dibuat dengan 2 sesi.');

        $this->get(route('admin.schedules.index'))->assertOk()->assertSee('Practical A');
        $occurrenceId = DB::table('practical_schedule_occurrences')->value('id');
        $this->put(route('admin.schedules.reservation', ['type' => 'practical', 'occurrence' => $occurrenceId]), [
            'room_id' => $roomId,
            'status' => 'reserved',
        ])->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseHas('room_reservations', [
            'practical_schedule_occurrence_id' => $occurrenceId,
            'room_id' => $roomId,
            'status' => 'reserved',
        ]);
    }

    public function test_non_admin_roles_cannot_manage_schedules(): void
    {
        $lecturer = $this->makeUser('lecturer', 'lecturerone');

        $this->actingAs($lecturer)
            ->get(route('admin.schedules.index'))
            ->assertForbidden();
    }

    private function createPeriod(): int
    {
        return DB::table('academic_periods')->insertGetId([
            'name' => '2026/2027 Ganjil',
            'starts_on' => '2026-01-05',
            'ends_on' => '2026-01-14',
            'is_active' => true,
        ]);
    }

    private function createClassFixture(int $periodId, string $suffix): array
    {
        $lecturer = $this->makeUser('lecturer', 'lecturer'.$suffix);
        $student = $this->makeUser('student', 'student'.$suffix);
        $cohortId = DB::table('cohorts')->insertGetId([
            'year' => $suffix === 'A' ? 2026 : 2025,
            'name' => 'Cohort '.$suffix,
            'is_active' => true,
        ]);
        $sectionId = DB::table('class_sections')->insertGetId([
            'cohort_id' => $cohortId,
            'name' => $suffix,
        ]);
        $courseId = DB::table('courses')->insertGetId([
            'code' => 'IN-'.$suffix.'101',
            'name' => 'Course '.$suffix,
            'credits' => 3,
            'is_active' => true,
        ]);
        $offeringId = DB::table('course_offerings')->insertGetId([
            'course_id' => $courseId,
            'academic_period_id' => $periodId,
            'class_section_id' => $sectionId,
            'offering_code' => 'OFFER-'.$suffix,
            'status' => 'active',
        ]);
        $instructorId = DB::table('course_instructors')->insertGetId([
            'course_offering_id' => $offeringId,
            'lecturer_id' => $lecturer->id,
            'teaching_period' => 'full_semester',
        ]);
        $committeeId = DB::table('class_committees')->insertGetId([
            'class_section_id' => $sectionId,
            'academic_period_id' => $periodId,
            'student_id' => $student->id,
            'is_active' => true,
        ]);

        return [
            'offering_id' => $offeringId,
            'instructor_id' => $instructorId,
            'committee_id' => $committeeId,
        ];
    }

    private function createPracticalFixture(int $courseOfferingId, string $suffix): array
    {
        $assistant = $this->makeUser('student', 'assistant'.$suffix);
        $practicalOfferingId = DB::table('practical_offerings')->insertGetId([
            'course_offering_id' => $courseOfferingId,
            'name' => 'Practical '.$suffix,
            'code' => 'PRACT-'.$suffix,
        ]);
        $groupId = DB::table('practical_groups')->insertGetId([
            'cohort_id' => DB::table('class_sections')
                ->where('id', DB::table('course_offerings')->where('id', $courseOfferingId)->value('class_section_id'))
                ->value('cohort_id'),
            'name' => 'Group '.$suffix,
        ]);
        $groupAssignmentId = DB::table('practical_group_assignments')->insertGetId([
            'practical_offering_id' => $practicalOfferingId,
            'practical_group_id' => $groupId,
        ]);
        $assistantId = DB::table('practical_assistants')->insertGetId([
            'practical_offering_id' => $practicalOfferingId,
            'assistant_id' => $assistant->id,
        ]);

        return [
            'offering_id' => $practicalOfferingId,
            'group_assignment_id' => $groupAssignmentId,
            'assistant_id' => $assistantId,
        ];
    }

    private function createRoom(): int
    {
        return DB::table('rooms')->insertGetId([
            'code' => 'R-101',
            'name' => 'Room 101',
            'room_type' => 'classroom',
            'capacity' => 30,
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
