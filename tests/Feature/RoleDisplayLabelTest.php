<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Tests\TestCase;

class RoleDisplayLabelTest extends TestCase
{
    public function test_admin_display_label_changes_without_changing_internal_role_identifier_or_stored_label(): void
    {
        $role = Role::query()->create([
            'name' => 'admin',
            'label' => 'Admin Prodi',
            'description' => 'Mengelola layanan operasional program studi.',
        ]);

        $this->assertSame('Administrasi Prodi', $role->display_label);
        $this->assertSame('admin', $role->name);
        $this->assertSame('Admin Prodi', $role->label);
    }

    public function test_user_management_displays_administrasi_prodi_for_the_admin_role(): void
    {
        $superAdminRole = Role::query()->create([
            'name' => 'super_admin',
            'label' => 'Super Admin',
            'description' => 'Mengelola sistem.',
        ]);
        $adminRole = Role::query()->create([
            'name' => 'admin',
            'label' => 'Admin Prodi',
            'description' => 'Mengelola layanan program studi.',
        ]);
        User::query()->create([
            'role_id' => $superAdminRole->id,
            'name' => 'Super Administrator',
            'username' => 'superadmin',
            'email' => 'superadmin@example.test',
            'password' => 'InitialPassword123!',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        User::query()->create([
            'role_id' => $adminRole->id,
            'name' => 'Operator Akademik',
            'username' => 'operator.akademik',
            'email' => 'operator@example.test',
            'password' => 'InitialPassword123!',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs(User::query()->where('username', 'superadmin')->firstOrFail())
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Administrasi Prodi')
            ->assertDontSee('Admin Prodi');
    }
}
