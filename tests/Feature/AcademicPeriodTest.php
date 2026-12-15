<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AcademicPeriodTest extends TestCase
{
    public function test_super_admin_can_create_and_activate_exactly_one_academic_period(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $this->actingAs($superAdmin);

        $this->post(route('admin.academic-periods.store'), [
            'name' => '2026/2027 Ganjil',
            'starts_on' => '2026-08-01',
            'ends_on' => '2026-12-31',
        ])->assertRedirect(route('admin.academic-periods.index'));

        $firstId = DB::table('academic_periods')->where('name', '2026/2027 Ganjil')->value('id');
        $secondId = DB::table('academic_periods')->insertGetId([
            'name' => '2026/2027 Genap',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-06-30',
            'is_active' => true,
        ]);

        $this->patch(route('admin.academic-periods.activate', $firstId))
            ->assertRedirect(route('admin.academic-periods.index'));

        $this->assertSame(1, DB::table('academic_periods')->where('is_active', true)->count());
        $this->assertDatabaseHas('academic_periods', ['id' => $firstId, 'is_active' => true]);
        $this->assertDatabaseHas('academic_periods', ['id' => $secondId, 'is_active' => false]);
    }

    public function test_end_date_must_not_precede_start_date(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        $this->actingAs($superAdmin)
            ->from(route('admin.academic-periods.create'))
            ->post(route('admin.academic-periods.store'), [
                'name' => 'Invalid Period',
                'starts_on' => '2026-12-15',
                'ends_on' => '2026-12-14',
            ])
            ->assertRedirect(route('admin.academic-periods.create'))
            ->assertSessionHasErrors('ends_on');

        $this->assertSame(0, DB::table('academic_periods')->count());
    }

    public function test_admin_prodi_cannot_manage_academic_periods(): void
    {
        $role = Role::create(['name' => 'admin', 'label' => 'Admin Prodi']);
        $admin = User::create([
            'role_id' => $role->id,
            'name' => 'Admin',
            'username' => 'adminprodi',
            'email' => 'admin@example.test',
            'password' => 'InitialPassword123!',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.academic-periods.index'))
            ->assertForbidden();
    }

    private function makeSuperAdmin(): User
    {
        $role = Role::create(['name' => 'super_admin', 'label' => 'Super Admin']);

        return User::create([
            'role_id' => $role->id,
            'name' => 'Super Admin',
            'username' => 'superadmin',
            'email' => 'superadmin@example.test',
            'password' => 'InitialPassword123!',
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }
}
