<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicPeriodController extends Controller
{
    public function index(Request $request, DashboardDataService $dashboard): View
    {
        return view('admin.academic-periods.index', array_merge(
            $dashboard->pageShell($request->user(), 'Semester', 'Atur tanggal semester dan pilih semester yang sedang berjalan.'),
            ['periods' => DB::table('academic_periods')->orderByDesc('starts_on')->paginate(15)]
        ));
    }

    public function create(Request $request, DashboardDataService $dashboard): View
    {
        return view('admin.academic-periods.form', array_merge(
            $dashboard->pageShell($request->user(), 'Tambah semester', 'Isi nama dan tanggal mulai serta selesai.'),
            ['period' => null]
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        DB::transaction(function () use ($request, $validated): void {
            DB::table('academic_periods')->insertGetId(array_merge($validated, [
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
            $this->logActivity($request->user(), 'created', "Created academic period {$validated['name']}.");
        });

        return redirect()->route('admin.academic-periods.index')->with('status', 'Periode dibuat dalam status nonaktif.');
    }

    public function edit(int $academicPeriod, Request $request, DashboardDataService $dashboard): View
    {
        $period = DB::table('academic_periods')->where('id', $academicPeriod)->firstOrFail();

        return view('admin.academic-periods.form', array_merge(
            $dashboard->pageShell($request->user(), 'Ubah semester', 'Perbarui nama atau tanggal semester.'),
            ['period' => $period]
        ));
    }

    public function update(int $academicPeriod, Request $request): RedirectResponse
    {
        $period = DB::table('academic_periods')->where('id', $academicPeriod)->firstOrFail();
        $validated = $request->validate($this->rules($period->id));

        DB::transaction(function () use ($request, $period, $validated): void {
            DB::table('academic_periods')->where('id', $period->id)->update(array_merge($validated, [
                'updated_at' => now(),
            ]));
            $this->logActivity($request->user(), 'updated', "Updated academic period {$validated['name']}.");
        });

        return redirect()->route('admin.academic-periods.index')->with('status', 'Periode diperbarui.');
    }

    public function activate(int $academicPeriod, Request $request): RedirectResponse
    {
        DB::transaction(function () use ($request, $academicPeriod): void {
            DB::table('academic_periods')->lockForUpdate()->get(['id']);
            $period = DB::table('academic_periods')->where('id', $academicPeriod)->firstOrFail();
            DB::table('academic_periods')->where('is_active', true)->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);
            DB::table('academic_periods')->where('id', $period->id)->update([
                'is_active' => true,
                'updated_at' => now(),
            ]);
            $this->logActivity($request->user(), 'activated', "Activated academic period {$period->name}.");
        });

        return redirect()->route('admin.academic-periods.index')->with('status', 'Periode aktif diperbarui.');
    }

    private function rules(?int $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:30', Rule::unique('academic_periods', 'name')->ignore($ignoreId)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ];
    }

    private function logActivity(User $user, string $action, string $description): void
    {
        DB::table('activity_logs')->insert([
            'user_id' => $user->id,
            'action' => $action,
            'module' => 'academic_periods',
            'description' => $description,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
