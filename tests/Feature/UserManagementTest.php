<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    public function test_only_super_admin_can_access_user_management(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_super_admin_can_create_an_account_with_a_hashed_temporary_password(): void
    {
        $superAdmin = $this->makeUser('super_admin');
        $role = Role::create(['name' => 'student', 'label' => 'Mahasiswa']);

        $this->actingAs($superAdmin)
            ->post(route('admin.users.store'), [
                'name' => 'Demo Student',
                'username' => 'demo.student',
                'email' => 'demo.student@example.test',
                'role_id' => $role->id,
                'is_active' => '1',
                'password' => 'TemporaryPassword123!',
                'password_confirmation' => 'TemporaryPassword123!',
            ])
            ->assertRedirect();

        $created = User::query()->where('username', 'demo.student')->firstOrFail();
        $this->assertSame($role->id, $created->role_id);
        $this->assertTrue($created->is_active);
        $this->assertTrue($created->must_change_password);
        $this->assertTrue(Hash::check('TemporaryPassword123!', $created->password));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superAdmin->id,
            'module' => 'user_management',
            'action' => 'created',
        ]);
    }

    public function test_duplicate_username_and_email_are_rejected(): void
    {
        $superAdmin = $this->makeUser('super_admin');
        $existing = $this->makeUser('student', 'existing.student', 'existing@example.test');
        $role = Role::create(['name' => 'lecturer', 'label' => 'Dosen']);

        $this->actingAs($superAdmin)
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), [
                'name' => 'Duplicate Account',
                'username' => $existing->username,
                'email' => $existing->email,
                'role_id' => $role->id,
                'is_active' => '1',
                'password' => 'TemporaryPassword123!',
                'password_confirmation' => 'TemporaryPassword123!',
            ])
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors(['username', 'email']);

        $this->assertSame(2, User::query()->count());
    }

    public function test_user_can_be_updated_and_password_reset_requires_change_on_next_login(): void
    {
        $superAdmin = $this->makeUser('super_admin');
        $lecturerRole = Role::create(['name' => 'lecturer', 'label' => 'Dosen']);
        $student = $this->makeUser('student', 'student.one', 'student.one@example.test');

        $this->actingAs($superAdmin)
            ->put(route('admin.users.update', $student), [
                'name' => 'Updated Student',
                'username' => $student->username,
                'email' => $student->email,
                'role_id' => $lecturerRole->id,
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.users.show', $student));

        $student->refresh();
        $this->assertSame('Updated Student', $student->name);
        $this->assertSame($lecturerRole->id, $student->role_id);
        $this->assertFalse($student->is_active);

        $this->patch(route('admin.users.password', $student), [
            'password' => 'NewTemporaryPassword123!',
            'password_confirmation' => 'NewTemporaryPassword123!',
        ])->assertRedirect();

        $student->refresh();
        $this->assertTrue($student->must_change_password);
        $this->assertTrue(Hash::check('NewTemporaryPassword123!', $student->password));
        $this->assertNotSame('NewTemporaryPassword123!', $student->password);
    }

    public function test_self_modification_and_deactivation_of_last_active_super_admin_are_blocked(): void
    {
        $superAdmin = $this->makeUser('super_admin');
        $anotherSuperAdmin = $this->makeUser('super_admin', 'second.superadmin');

        $this->actingAs($superAdmin)
            ->get(route('admin.users.edit', $superAdmin))
            ->assertForbidden();

        $this->patch(route('admin.users.status', $superAdmin), ['is_active' => '0'])
            ->assertForbidden();

        DB::table('users')->where('id', $superAdmin->id)->update(['is_active' => false]);

        $this->patch(route('admin.users.status', $anotherSuperAdmin), ['is_active' => '0'])
            ->assertSessionHasErrors('is_active');

        $this->assertFalse($superAdmin->refresh()->is_active);
        $this->assertTrue($anotherSuperAdmin->refresh()->is_active);
        $this->assertSame(0, DB::table('activity_logs')->count());
    }

    public function test_last_active_super_admin_cannot_be_demoted(): void
    {
        $superAdmin = $this->makeUser('super_admin');
        $adminRole = Role::create(['name' => 'admin', 'label' => 'Admin Prodi']);

        $this->actingAs($superAdmin);

        $otherSuperAdmin = User::create([
            'role_id' => $superAdmin->role_id,
            'name' => 'Second Super Admin',
            'username' => 'second.superadmin',
            'email' => 'second.superadmin@example.test',
            'password' => 'InitialPassword123!',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        DB::table('users')->where('id', $superAdmin->id)->update(['is_active' => false]);

        $this->put(route('admin.users.update', $otherSuperAdmin), [
            'name' => $otherSuperAdmin->name,
            'username' => $otherSuperAdmin->username,
            'email' => $otherSuperAdmin->email,
            'role_id' => $adminRole->id,
            'is_active' => '1',
        ])
            ->assertSessionHasErrors('is_active');

        $this->assertSame('super_admin', $otherSuperAdmin->refresh()->role->name);
    }

    private function makeUser(string $roleName, string $username = 'account', ?string $email = null): User
    {
        $role = Role::query()->firstOrCreate(
            ['name' => $roleName],
            ['label' => ucfirst(str_replace('_', ' ', $roleName))]
        );

        return User::create([
            'role_id' => $role->id,
            'name' => 'Test User',
            'username' => $username,
            'email' => $email ?? $username.'@example.test',
            'password' => 'InitialPassword123!',
            'must_change_password' => false,
            'is_active' => true,
        ]);
    }
}
