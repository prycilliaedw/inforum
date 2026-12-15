<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    #[DataProvider('roleDashboards')]
    public function test_role_dashboard_renders_with_empty_data(
        string $roleName,
        string $routeName,
        string $heading
    ): void {
        $user = $this->makeUser($roleName);

        $this->actingAs($user)
            ->get(route($routeName))
            ->assertOk()
            ->assertSee($heading)
            ->assertSee('Belum ada data');
    }

    public static function roleDashboards(): array
    {
        return [
            'super admin' => ['super_admin', 'dashboard.super_admin', 'Dashboard'],
            'admin' => ['admin', 'dashboard.admin', 'Dashboard Administrasi Prodi'],
            'lecturer' => ['lecturer', 'dashboard.lecturer', 'Dashboard Dosen'],
            'student' => ['student', 'dashboard.student', 'Dashboard Mahasiswa'],
        ];
    }

    public function test_lecturer_dashboard_only_returns_the_authenticated_lecturers_courses(): void
    {
        $periodId = $this->createAcademicPeriod();
        $lecturer = $this->makeUser('lecturer');
        $otherLecturer = $this->makeUser('lecturer', 'other_lecturer');
        $courseOne = $this->createCourse('IN101', 'Data Structures');
        $courseTwo = $this->createCourse('IN202', 'Networks');
        $offeringOne = $this->createOffering($courseOne, $periodId);
        $offeringTwo = $this->createOffering($courseTwo, $periodId);
        $this->createInstructor($offeringOne, $lecturer);
        $this->createInstructor($offeringTwo, $otherLecturer);

        $data = app(DashboardDataService::class)->lecturer($lecturer);

        $this->assertSame(1, $data['stats'][0]['value']);
        $this->assertSame(['IN101'], $data['courses']->pluck('code')->all());
    }

    public function test_student_dashboard_scopes_academics_services_and_announcements_to_that_student(): void
    {
        $periodId = $this->createAcademicPeriod();
        $student = $this->makeUser('student');
        $otherStudent = $this->makeUser('student', 'other_student');
        $cohortOne = $this->createCohort(2024);
        $cohortTwo = $this->createCohort(2025);
        $sectionOne = $this->createSection($cohortOne, 'A');
        $sectionTwo = $this->createSection($cohortTwo, 'B');
        $this->createStudentRecord($student, $periodId, $cohortOne, $sectionOne);
        $this->createStudentRecord($otherStudent, $periodId, $cohortTwo, $sectionTwo);

        $courseOne = $this->createCourse('IN301', 'Algorithms');
        $courseTwo = $this->createCourse('IN401', 'Distributed Systems');
        $offeringOne = $this->createOffering($courseOne, $periodId, $sectionOne);
        $this->createOffering($courseTwo, $periodId, $sectionTwo);

        $serviceTypeId = DB::table('service_types')->insertGetId([
            'code' => 'academic_letter',
            'name' => 'Academic Letter',
            'is_active' => true,
        ]);
        $this->createServiceRequest($student, $serviceTypeId, 'SR-OWN');
        $this->createServiceRequest($otherStudent, $serviceTypeId, 'SR-OTHER');

        $administrator = $this->makeUser('admin');
        $ownAnnouncement = $this->createAnnouncement($administrator, 'For this student');
        $otherAnnouncement = $this->createAnnouncement($administrator, 'For another student');
        $this->createAnnouncementTarget($ownAnnouncement, 'student', ['student_id' => $student->id]);
        $this->createAnnouncementTarget($otherAnnouncement, 'student', ['student_id' => $otherStudent->id]);

        $data = app(DashboardDataService::class)->student($student);

        $this->assertSame(1, $data['stats'][0]['value']);
        $this->assertSame(['IN301'], $data['courses']->pluck('code')->all());
        $this->assertSame(['SR-OWN'], $data['serviceRequests']->pluck('reference_number')->all());
        $this->assertSame(['For this student'], $data['announcements']->pluck('title')->all());
        $this->assertSame(1, $data['unreadAnnouncements']);
    }

    public function test_additional_assignments_use_assignment_records_and_their_domain_links(): void
    {
        $periodId = $this->createAcademicPeriod();
        $kaprodi = $this->makeUser('lecturer');
        $labHead = $this->makeUser('lecturer', 'lab_head');
        $komti = $this->makeUser('student');
        $asdos = $this->makeUser('student', 'assistant');

        $kaprodiType = $this->createAssignmentType('kaprodi', 'Kaprodi');
        $labType = $this->createAssignmentType('kepala_lab', 'Kepala Laboratorium');
        $komtiType = $this->createAssignmentType('komti', 'Komisaris Tingkat');
        $asdosType = $this->createAssignmentType('asdos', 'Asisten Dosen');
        $this->assign($kaprodi, $kaprodiType, $periodId);
        $this->assign($labHead, $labType, $periodId);
        $this->assign($komti, $komtiType, $periodId);
        $this->assign($asdos, $asdosType, $periodId);

        $cohortId = $this->createCohort(2023);
        $sectionId = $this->createSection($cohortId, 'C');
        DB::table('class_committees')->insert([
            'class_section_id' => $sectionId,
            'academic_period_id' => $periodId,
            'student_id' => $komti->id,
            'is_active' => true,
        ]);

        $courseId = $this->createCourse('IN501', 'Software Engineering');
        $offeringId = $this->createOffering($courseId, $periodId);
        $practicalId = DB::table('practical_offerings')->insertGetId([
            'course_offering_id' => $offeringId,
            'name' => 'Software Engineering Lab',
        ]);
        DB::table('practical_assistants')->insert([
            'practical_offering_id' => $practicalId,
            'assistant_id' => $asdos->id,
        ]);

        $dashboard = app(DashboardDataService::class);
        $kaprodiData = $dashboard->lecturer($kaprodi);
        $labData = $dashboard->lecturer($labHead);
        $komtiData = $dashboard->student($komti);
        $asdosData = $dashboard->student($asdos);

        $this->assertNotNull($kaprodiData['kaprodiOverview']);
        $this->assertFalse($kaprodiData['kaprodiOverview']['performanceAvailable']);
        $this->assertNotNull($labData['kepalaLabOverview']);
        $this->assertCount(1, $komtiData['komtiOverview']['committees']);
        $this->assertCount(1, $asdosData['asdosOverview']['offerings']);
    }

    private function makeUser(string $roleName, ?string $username = null): User
    {
        $role = Role::query()->firstOrCreate(
            ['name' => $roleName],
            ['label' => ucfirst(str_replace('_', ' ', $roleName))]
        );
        $username ??= $roleName.'_'.uniqid();

        return User::create([
            'role_id' => $role->id,
            'name' => ucfirst(str_replace('_', ' ', $username)),
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => 'TestPassword123!',
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    private function createAcademicPeriod(): int
    {
        return DB::table('academic_periods')->insertGetId([
            'name' => '2026/2027 Ganjil',
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addMonths(6)->toDateString(),
            'is_active' => true,
        ]);
    }

    private function createCohort(int $year): int
    {
        return DB::table('cohorts')->insertGetId([
            'year' => $year,
            'name' => (string) $year,
            'is_active' => true,
        ]);
    }

    private function createSection(int $cohortId, string $name): int
    {
        return DB::table('class_sections')->insertGetId([
            'cohort_id' => $cohortId,
            'name' => $name,
        ]);
    }

    private function createStudentRecord(User $student, int $periodId, int $cohortId, int $sectionId): void
    {
        DB::table('student_academic_records')->insert([
            'student_id' => $student->id,
            'academic_period_id' => $periodId,
            'cohort_id' => $cohortId,
            'class_section_id' => $sectionId,
            'status' => 'active',
        ]);
    }

    private function createCourse(string $code, string $name): int
    {
        return DB::table('courses')->insertGetId([
            'code' => $code,
            'name' => $name,
            'credits' => 3,
            'is_active' => true,
        ]);
    }

    private function createOffering(int $courseId, int $periodId, ?int $sectionId = null): int
    {
        return DB::table('course_offerings')->insertGetId([
            'course_id' => $courseId,
            'academic_period_id' => $periodId,
            'class_section_id' => $sectionId,
            'status' => 'active',
        ]);
    }

    private function createInstructor(int $offeringId, User $lecturer): void
    {
        DB::table('course_instructors')->insert([
            'course_offering_id' => $offeringId,
            'lecturer_id' => $lecturer->id,
            'teaching_period' => 'full_semester',
        ]);
    }

    private function createServiceRequest(User $student, int $serviceTypeId, string $reference): void
    {
        DB::table('service_requests')->insert([
            'service_type_id' => $serviceTypeId,
            'student_id' => $student->id,
            'reference_number' => $reference,
            'purpose' => 'Test dashboard data scope',
            'status' => 'submitted',
        ]);
    }

    private function createAnnouncement(User $creator, string $title): int
    {
        return DB::table('announcements')->insertGetId([
            'created_by' => $creator->id,
            'title' => $title,
            'body' => 'Announcement visible to a specific test account.',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
    }

    private function createAnnouncementTarget(int $announcementId, string $targetType, array $target): void
    {
        DB::table('announcement_targets')->insert(array_merge([
            'announcement_id' => $announcementId,
            'target_type' => $targetType,
        ], $target));
    }

    private function createAssignmentType(string $code, string $name): int
    {
        return DB::table('assignment_types')->insertGetId([
            'code' => $code,
            'name' => $name,
        ]);
    }

    private function assign(User $user, int $assignmentTypeId, int $periodId): void
    {
        DB::table('user_assignments')->insert([
            'user_id' => $user->id,
            'assignment_type_id' => $assignmentTypeId,
            'academic_period_id' => $periodId,
            'is_active' => true,
        ]);
    }
}
