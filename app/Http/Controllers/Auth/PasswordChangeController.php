<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PasswordChangeController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->must_change_password) {
            return redirect()->route($this->dashboardRoute($user));
        }

        return view('auth.change-password');
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->must_change_password) {
            return redirect()->route($this->dashboardRoute($user));
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'confirmed'],
        ]);

        $user->password = Hash::make($validated['password']);
        $user->must_change_password = false;
        $user->save();

        $request->session()->regenerate();

        return redirect()->route($this->dashboardRoute($user));
    }

    private function dashboardRoute(User $user): string
    {
        return match ($user->role?->name) {
            'super_admin' => 'dashboard.super_admin',
            'admin' => 'dashboard.admin',
            'lecturer' => 'dashboard.lecturer',
            'student' => 'dashboard.student',
            default => abort(403, 'This account has no supported INFORUM role.'),
        };
    }
}
