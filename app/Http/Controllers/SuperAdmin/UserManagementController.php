<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request, DashboardDataService $dashboard): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', 'string', 'exists:roles,name'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $users = User::query()
            ->with('role')
            ->when($validated['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('username', 'like', '%'.$search.'%');
                });
            })
            ->when($validated['role'] ?? null, fn (Builder $query, string $role) => $query->whereHas(
                'role',
                fn (Builder $roleQuery) => $roleQuery->where('name', $role)
            ))
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where(
                'is_active',
                $status === 'active'
            ))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', array_merge(
            $dashboard->pageShell($request->user(), 'Kelola akun', 'Cari, tambah, dan atur akun pengguna.'),
            ['users' => $users, 'roles' => Role::query()->orderBy('label')->get()]
        ));
    }

    public function create(Request $request, DashboardDataService $dashboard): View
    {
        return view('admin.users.form', array_merge(
            $dashboard->pageShell($request->user(), 'Tambah akun', 'Isi nama lengkap, ID login sesuai peran, dan hak akses.'),
            ['account' => new User(), 'roles' => Role::query()->orderBy('label')->get(), 'editing' => false]
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->userRules());
        $password = $request->validate([
            'password' => ['required', 'string', 'regex:/^[0-9]{8}$/', 'confirmed'],
        ], [
            'password.regex' => 'Kata sandi awal harus berisi tanggal lahir dengan format ddmmyyyy.',
        ])['password'];

        $user = DB::transaction(function () use ($validated, $password, $request): User {
            $user = User::create([
                'role_id' => $validated['role_id'],
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? null,
                'password' => Hash::make($password),
                'is_active' => (bool) ($validated['is_active'] ?? true),
                'must_change_password' => true,
            ]);

            $this->logActivity($request, 'created', "Created account {$user->username}.");

            return $user;
        });

        return redirect()->route('admin.users.show', $user)->with('status', 'Akun berhasil dibuat.');
    }

    public function show(User $user, Request $request, DashboardDataService $dashboard): View
    {
        $user->load('role');

        return view('admin.users.show', array_merge(
            $dashboard->pageShell($request->user(), 'Detail akun', 'Lihat identitas dan status akun.'),
            ['account' => $user]
        ));
    }

    public function edit(User $user, Request $request, DashboardDataService $dashboard): View
    {
        $this->preventSelfMutation($request, $user);

        return view('admin.users.form', array_merge(
            $dashboard->pageShell($request->user(), 'Ubah akun', 'Perbarui nama, ID login, dan hak akses pengguna.'),
            ['account' => $user, 'roles' => Role::query()->orderBy('label')->get(), 'editing' => true]
        ));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->preventSelfMutation($request, $user);
        $validated = $request->validate($this->userRules($user));
        $newActive = (bool) ($validated['is_active'] ?? false);
        $newRole = Role::query()->findOrFail($validated['role_id']);

        DB::transaction(function () use ($request, $user, $validated, $newActive, $newRole): void {
            $this->protectLastActiveSuperAdmin($user, $newRole->name, $newActive);

            $user->update([
                'role_id' => $newRole->id,
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? null,
                'is_active' => $newActive,
            ]);

            $this->logActivity($request, 'updated', "Updated account {$user->username}.");
        });

        return redirect()->route('admin.users.show', $user)->with('status', 'Akun berhasil diperbarui.');
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $this->preventSelfMutation($request, $user);
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $active = (bool) $validated['is_active'];

        DB::transaction(function () use ($request, $user, $active): void {
            $this->protectLastActiveSuperAdmin($user, $user->role()->value('name'), $active);
            $user->update(['is_active' => $active]);
            $status = $active ? 'activated' : 'deactivated';
            $this->logActivity($request, $status, "Account {$user->username} was {$status}.");
        });

        return back()->with('status', $active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->preventSelfMutation($request, $user);
        $validated = $request->validate([
            'password' => ['required', 'string', 'regex:/^[0-9]{8}$/', 'confirmed'],
        ], [
            'password.regex' => 'Kata sandi awal harus berisi tanggal lahir dengan format ddmmyyyy.',
        ]);

        DB::transaction(function () use ($request, $user, $validated): void {
            $user->update([
                'password' => Hash::make($validated['password']),
                'must_change_password' => true,
            ]);
            $this->logActivity($request, 'password_reset', "Reset password for {$user->username}.");
        });

        return back()->with('status', 'Kata sandi direset; pengguna wajib menggantinya saat masuk.');
    }

    private function userRules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'username' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'username')->ignore($user),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    private function preventSelfMutation(Request $request, User $user): void
    {
        abort_if($request->user()?->is($user), 403, 'Akun Super Admin yang sedang digunakan dilindungi dari perubahan di modul ini.');
    }

    private function protectLastActiveSuperAdmin(User $user, string $newRole, bool $newActive): void
    {
        if (
            $user->is_active
            && $user->role()->value('name') === 'super_admin'
            && (! $newActive || $newRole !== 'super_admin')
            && User::query()
                ->where('is_active', true)
                ->whereHas('role', fn (Builder $query) => $query->where('name', 'super_admin'))
                ->lockForUpdate()
                ->pluck('id')
                ->count() <= 1
        ) {
            throw ValidationException::withMessages([
                'is_active' => 'Akun Super Admin aktif terakhir tidak dapat dinonaktifkan atau diturunkan perannya.',
            ]);
        }
    }

    private function logActivity(Request $request, string $action, string $description): void
    {
        DB::table('activity_logs')->insert([
            'user_id' => $request->user()->id,
            'action' => $action,
            'module' => 'user_management',
            'description' => $description,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
