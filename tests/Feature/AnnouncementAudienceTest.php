<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnnouncementAudienceTest extends TestCase
{
    public function test_admin_targets_students_and_student_can_only_read_matching_announcements(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        $student = $this->makeUser('student', 'student.one');
        $outsider = $this->makeUser('student', 'student.outside');
        [$sectionId, $periodId] = $this->createAcademicRecords($student, $outsider);

        $this->actingAs($admin)
            ->get(route('admin.announcements.index'))
            ->assertOk()
            ->assertSee('Buat pengumuman');
        $this->post(route('admin.announcements.store'), [
            'title' => 'Class A schedule update',
            'body' => 'Class A will meet in room 101.',
            'status' => 'published',
            'target' => 'class_section:'.$sectionId,
        ])->assertRedirect(route('admin.announcements.index'));

        $announcementId = (int) DB::table('announcements')->value('id');
        $this->assertDatabaseHas('announcement_targets', [
            'announcement_id' => $announcementId,
            'target_type' => 'class_section',
            'class_section_id' => $sectionId,
            'cohort_id' => null,
            'student_id' => null,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $student->id,
            'type' => 'announcement',
            'title' => 'Pengumuman #'.$announcementId,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $outsider->id,
            'title' => 'Pengumuman #'.$announcementId,
        ]);

        $this->actingAs($student)
            ->get(route('student.announcements.index'))
            ->assertOk()
            ->assertSee('Class A schedule update')
            ->assertSee('Class A will meet in room 101.');
        $this->post(route('student.announcements.read', $announcementId))
            ->assertRedirect(route('student.announcements.index'));
        $this->assertDatabaseHas('announcement_reads', [
            'announcement_id' => $announcementId,
            'user_id' => $student->id,
        ]);

        $this->actingAs($outsider)
            ->get(route('student.announcements.index'))
            ->assertOk()
            ->assertDontSee('Class A schedule update');
        $this->post(route('student.announcements.read', $announcementId))->assertNotFound();

        $this->actingAs($admin)
            ->post(route('admin.announcements.targets.store', $announcementId), [
                'target' => 'all_students',
            ])
            ->assertRedirect(route('admin.announcements.index'));
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_draft_announcement_does_not_notify_until_published(): void
    {
        $admin = $this->makeUser('admin', 'adminprodi');
        $student = $this->makeUser('student', 'student.one');
        $outsider = $this->makeUser('student', 'student.outside');

        $this->actingAs($admin)
            ->post(route('admin.announcements.store'), [
                'title' => 'Draft note',
                'body' => 'Not visible until published.',
                'status' => 'draft',
                'target' => 'all_students',
            ])->assertRedirect();

        $announcementId = (int) DB::table('announcements')->value('id');
        $this->assertDatabaseCount('notifications', 0);

        $this->patch(route('admin.announcements.status', $announcementId), ['status' => 'published'])
            ->assertRedirect(route('admin.announcements.index'));
        $this->assertDatabaseCount('notifications', 2);
        $this->actingAs($student)->get(route('student.announcements.index'))->assertSee('Draft note');
        $this->actingAs($outsider)->get(route('student.announcements.index'))->assertSee('Draft note');
    }

    private function createAcademicRecords(User $student, User $outsider): array
    {
        $periodId = DB::table('academic_periods')->insertGetId([
            'name' => '2026/2027 Ganjil',
            'starts_on' => '2026-08-01',
            'ends_on' => '2027-01-31',
            'is_active' => true,
        ]);
        $cohortId = DB::table('cohorts')->insertGetId([
            'year' => 2026,
            'name' => 'Cohort A',
            'is_active' => true,
        ]);
        $otherCohortId = DB::table('cohorts')->insertGetId([
            'year' => 2025,
            'name' => 'Cohort B',
            'is_active' => true,
        ]);
        $sectionId = DB::table('class_sections')->insertGetId(['cohort_id' => $cohortId, 'name' => 'A']);
        $otherSectionId = DB::table('class_sections')->insertGetId(['cohort_id' => $otherCohortId, 'name' => 'B']);
        foreach ([[$student, $cohortId, $sectionId], [$outsider, $otherCohortId, $otherSectionId]] as [$user, $cohort, $section]) {
            DB::table('student_academic_records')->insert([
                'student_id' => $user->id,
                'academic_period_id' => $periodId,
                'cohort_id' => $cohort,
                'class_section_id' => $section,
                'status' => 'active',
            ]);
        }

        return [$sectionId, $periodId];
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
