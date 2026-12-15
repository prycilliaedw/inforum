<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DemoAcademicDataSeeder;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SeededDashboardTest extends TestCase
{
    #[DataProvider('demoDashboards')]
    public function test_demo_accounts_render_their_data_backed_dashboards(
        string $username,
        string $routeName,
        string $expectedContent
    ): void {
        foreach ([
            'super_admin' => 'Super Admin',
            'admin' => 'Admin Prodi',
            'lecturer' => 'Dosen',
            'student' => 'Mahasiswa',
        ] as $name => $label) {
            Role::query()->firstOrCreate(['name' => $name], ['label' => $label]);
        }
        if ($username === 'STF-0001') {
            $roleId = Role::query()->where('name', 'super_admin')->value('id');
            User::query()->firstOrCreate(['username' => 'superadmin'], [
                'role_id' => $roleId,
                'name' => 'Existing Super Administrator',
                'email' => 'superadmin@example.test',
                'password' => 'ExistingPassword123!',
                'must_change_password' => false,
                'is_active' => true,
            ]);
        }

        app(DemoAcademicDataSeeder::class)->run();
        $user = User::query()->where('username', $username)->firstOrFail();
        DB::table('users')->where('id', $user->id)->update(['must_change_password' => false]);
        $user->refresh();

        $this->actingAs($user)
            ->get(route($routeName))
            ->assertOk()
            ->assertSee($expectedContent);
    }

    public static function demoDashboards(): array
    {
        return [
            'super admin' => ['STF-0001', 'dashboard.super_admin', 'Kelola akun'],
            'admin prodi' => ['STF-0002', 'dashboard.admin', 'LAY-2026-0001'],
            'lecturer' => ['0023048301', 'dashboard.lecturer', 'Pemrograman Web'],
            'student' => ['G1A026001', 'dashboard.student', 'Sistem Informasi Akademik Informatika'],
        ];
    }
}
