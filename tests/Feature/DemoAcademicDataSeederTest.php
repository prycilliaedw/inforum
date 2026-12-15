<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DemoAcademicDataSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoAcademicDataSeederTest extends TestCase
{
    public function test_demo_seeder_normalizes_legacy_accounts_and_is_idempotent(): void
    {
        $role = Role::create([
            'name' => 'super_admin',
            'label' => 'Super Admin',
            'description' => 'Preserved role metadata.',
        ]);
        $legacySuperAdmin = User::create([
            'role_id' => $role->id,
            'name' => 'Existing Super Administrator',
            'username' => 'superadmin',
            'email' => 'superadmin@example.test',
            'password' => 'ExistingRootPassword123!',
            'must_change_password' => false,
            'is_active' => true,
        ]);
        foreach ([
            'admin' => 'Admin Prodi',
            'lecturer' => 'Dosen',
            'student' => 'Mahasiswa',
        ] as $name => $label) {
            Role::create(['name' => $name, 'label' => $label]);
        }
        $legacySuperAdminId = $legacySuperAdmin->id;
        $seeder = app(DemoAcademicDataSeeder::class);

        $seeder->run();
        $countsAfterFirstRun = $this->demoTableCounts();
        $seeder->run();
        $countsAfterSecondRun = $this->demoTableCounts();

        $this->assertSame($countsAfterFirstRun, $countsAfterSecondRun);
        $superAdmin = User::query()->findOrFail($legacySuperAdminId);
        $this->assertSame('STF-0001', $superAdmin->username);
        $this->assertSame('Fajar Nugraha Pratama', $superAdmin->name);
        $this->assertSame('fajar.pratama@example.test', $superAdmin->email);
        $this->assertTrue($superAdmin->must_change_password);
        $this->assertTrue($superAdmin->is_active);
        $this->assertTrue(Hash::check('14021985', $superAdmin->password));
        $this->assertSame(7, User::query()->count());

        foreach ([
            'STF-0002' => ['admin', '22081986'],
            '0023048301' => ['lecturer', '03051980'],
            '0015108004' => ['lecturer', '17111983'],
            'G1A026001' => ['student', '12032006'],
            'G1A026014' => ['student', '27072006'],
            'G1A026027' => ['student', '09092006'],
        ] as $username => [$roleName, $initialPassword]) {
            $demoUser = User::query()->where('username', $username)->firstOrFail();
            $this->assertSame($roleName, $demoUser->role->name);
            $this->assertTrue($demoUser->must_change_password);
            $this->assertTrue($demoUser->is_active);
            $this->assertTrue(Hash::check($initialPassword, $demoUser->password));
        }

        $this->assertDatabaseHas('queue_requests', [
            'request_type' => 'project_group',
            'status' => 'registered',
        ]);
        $this->assertDatabaseHas('room_reservations', [
            'status' => 'reserved',
        ]);
        $this->assertDatabaseHas('supervision_record_participants', [
            'participation_type' => 'attended',
        ]);
        $this->assertDatabaseHas('supervision_validations', [
            'version_number' => 1,
            'status' => 'student_confirmed',
        ]);
    }

    private function demoTableCounts(): array
    {
        $tables = [
            'academic_periods', 'assignment_types', 'cohorts', 'class_sections', 'practical_groups',
            'student_academic_records', 'courses', 'course_offerings', 'course_instructors',
            'class_committees', 'practical_offerings', 'practical_group_assignments',
            'practical_assistants', 'project_types', 'project_assignments',
            'project_assignment_members', 'project_supervisors', 'rooms',
            'class_schedule_series', 'class_schedule_occurrences', 'practical_schedule_series',
            'practical_schedule_occurrences', 'service_types', 'service_requests',
            'exam_registrations', 'exam_schedules', 'exam_participants', 'room_reservations',
            'queue_sessions', 'queue_requests', 'queue_allocations', 'queue_status_histories',
            'supervision_records', 'supervision_record_participants', 'supervision_validations',
            'supervision_student_responses', 'supervision_admin_reviews', 'announcement_categories',
            'announcements', 'announcement_targets', 'notifications', 'users',
        ];

        $counts = [];
        foreach ($tables as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        return $counts;
    }
}
