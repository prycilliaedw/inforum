<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function superAdmin(Request $request, DashboardDataService $dashboard): View
    {
        return view('dashboards.super-admin', $dashboard->superAdmin($this->authenticatedUser($request)));
    }

    public function admin(Request $request, DashboardDataService $dashboard): View
    {
        return view('dashboards.admin', $dashboard->admin($this->authenticatedUser($request)));
    }

    public function lecturer(Request $request, DashboardDataService $dashboard): View
    {
        return view('dashboards.lecturer', $dashboard->lecturer($this->authenticatedUser($request)));
    }

    public function student(Request $request, DashboardDataService $dashboard): View
    {
        return view('dashboards.student', $dashboard->student($this->authenticatedUser($request)));
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
