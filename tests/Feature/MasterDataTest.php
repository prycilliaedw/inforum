<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    public function test_super_admin_can_create_and_filter_a_master_data_record(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        $this->actingAs($superAdmin)
            ->post(route('admin.master-data.store', 'courses'), [
                'code' => 'IN999',
                'name' => 'Secure Software',
                'credits' => 3,
                'description' => 'Demo catalog record.',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.master-data.index', 'courses'));

        $this->get(route('admin.master-data.index', ['catalog' => 'courses', 'q' => 'IN999']))
            ->assertOk()
            ->assertSee('IN999')
            ->assertSee('Secure Software');
    }

    public function test_duplicate_catalog_codes_and_invalid_project_member_limits_are_rejected(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $this->actingAs($superAdmin);

        $payload = [
            'code' => 'IN999',
            'name' => 'Secure Software',
            'credits' => 3,
            'description' => null,
            'is_active' => '1',
        ];
        $this->post(route('admin.master-data.store', 'courses'), $payload)->assertRedirect();
        $this->from(route('admin.master-data.create', 'courses'))
            ->post(route('admin.master-data.store', 'courses'), $payload)
            ->assertSessionHasErrors('code');

        $this->from(route('admin.master-data.create', 'project-types'))
            ->post(route('admin.master-data.store', 'project-types'), [
                'code' => 'bad_limits',
                'name' => 'Invalid limits',
                'min_members' => 5,
                'max_members' => 2,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('max_members');
    }

    public function test_referenced_master_data_cannot_be_deleted(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $cohortId = DB::table('cohorts')->insertGetId([
            'year' => 2025,
            'name' => '2025',
            'is_active' => true,
        ]);
        $sectionId = DB::table('class_sections')->insertGetId([
            'cohort_id' => $cohortId,
            'name' => 'A',
        ]);

        $this->actingAs($superAdmin)
            ->delete(route('admin.master-data.destroy', ['catalog' => 'cohorts', 'record' => $cohortId]))
            ->assertSessionHasErrors('record');

        $this->assertDatabaseHas('cohorts', ['id' => $cohortId]);
        $this->assertDatabaseHas('class_sections', ['id' => $sectionId]);
    }

    public function test_non_super_admin_cannot_manage_master_data(): void
    {
        $adminRole = Role::create(['name' => 'admin', 'label' => 'Admin Prodi']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'name' => 'Admin',
            'username' => 'adminprodi',
            'email' => 'admin@example.test',
            'password' => 'InitialPassword123!',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.master-data.catalogs'))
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
