<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    #[DataProvider('roleDashboards')]
    public function test_active_users_are_sent_to_their_role_dashboard(
        string $roleName,
        string $dashboardRoute
    ): void
    {
        $user = $this->makeUser($roleName);
        $this->withSession(['before_login' => 'present']);
        $session = $this->app['session']->driver();
        $oldSessionId = $session->getId();

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'InitialPassword123!',
        ])
            ->assertRedirect(route($dashboardRoute));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, $session->getId());
    }

    public static function roleDashboards(): array
    {
        return [
            'super admin' => ['super_admin', 'dashboard.super_admin'],
            'admin' => ['admin', 'dashboard.admin'],
            'lecturer' => ['lecturer', 'dashboard.lecturer'],
            'student' => ['student', 'dashboard.student'],
        ];
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $user = $this->makeUser('student');

        $this->from(route('login'))
            ->post(route('login.store'), [
                'username' => $user->username,
                'password' => 'incorrect-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_inactive_accounts_cannot_log_in(): void
    {
        $user = $this->makeUser('student', active: false);

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'InitialPassword123!',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_dashboard_routes_are_restricted_to_the_matching_role(): void
    {
        $user = $this->makeUser('student');
        $this->actingAs($user);

        $this->get(route('dashboard.admin'))->assertForbidden();
        $this->get(route('dashboard.student'))->assertOk();
    }

    public function test_deactivated_existing_session_cannot_access_role_protected_routes(): void
    {
        $user = $this->makeUser('student');
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get(route('dashboard.student'))->assertForbidden();
    }

    public function test_first_login_requires_a_password_change_before_accessing_dashboards(): void
    {
        $user = $this->makeUser('lecturer', mustChangePassword: true);

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'InitialPassword123!',
        ])->assertRedirect(route('password.change'));

        $this->get(route('password.change'))
            ->assertOk()
            ->assertSee('Perbarui kata sandi');

        $this->get(route('dashboard.lecturer'))->assertRedirect(route('password.change'));

        $this->put(route('password.change.update'), [
            'password' => 'A much safer password 123!',
            'password_confirmation' => 'A much safer password 123!',
        ])->assertRedirect(route('dashboard.lecturer'));

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('A much safer password 123!', $user->password));
    }

    public function test_regular_users_cannot_use_the_forced_password_change_endpoint(): void
    {
        $user = $this->makeUser('student');
        $this->actingAs($user)
            ->put(route('password.change.update'), [
                'password' => 'A much safer password 123!',
                'password_confirmation' => 'A much safer password 123!',
            ])
            ->assertRedirect(route('dashboard.student'));

        $this->assertTrue(Hash::check('InitialPassword123!', $user->refresh()->password));
    }

    public function test_logout_invalidates_the_authenticated_session(): void
    {
        $user = $this->makeUser('admin');
        $this->actingAs($user)->withSession(['logout_marker' => 'present']);
        $session = $this->app['session']->driver();
        $oldSessionId = $session->getId();

        $this->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('logout_marker');

        $this->assertGuest();
        $this->assertNotSame($oldSessionId, $session->getId());
    }

    private function makeUser(
        string $roleName,
        bool $mustChangePassword = false,
        bool $active = true
    ): User {
        $role = Role::create([
            'name' => $roleName,
            'label' => ucfirst(str_replace('_', ' ', $roleName)),
        ]);

        return User::create([
            'role_id' => $role->id,
            'name' => 'Test User',
            'username' => $roleName.'_user',
            'email' => $roleName.'@example.test',
            'password' => 'InitialPassword123!',
            'must_change_password' => $mustChangePassword,
            'is_active' => $active,
        ]);
    }
}
