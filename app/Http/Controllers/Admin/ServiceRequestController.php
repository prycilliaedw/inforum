<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServiceRequestController extends Controller
{
    public function index(Request $request, DashboardDataService $dashboard): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['submitted', 'in_review', 'completed', 'rejected'])],
        ]);
        $query = DB::table('service_requests as request')
            ->join('users as student', 'student.id', '=', 'request.student_id')
            ->join('service_types as type', 'type.id', '=', 'request.service_type_id');

        if ($search = $filters['q'] ?? null) {
            $query->where(function ($query) use ($search): void {
                $query->where('request.reference_number', 'like', '%'.$search.'%')
                    ->orWhere('student.name', 'like', '%'.$search.'%')
                    ->orWhere('student.username', 'like', '%'.$search.'%');
            });
        }

        if ($status = $filters['status'] ?? null) {
            $query->where('request.status', $status);
        }

        return view('admin.service-requests.index', array_merge(
            $dashboard->pageShell($request->user(), 'Layanan mahasiswa', 'Periksa permintaan dan catat tindak lanjutnya.'),
            [
                'requests' => $query->select('request.*', 'student.name as student_name', 'student.username', 'type.name as service_name')
                    ->orderByDesc('request.created_at')
                    ->paginate(15)
                    ->withQueryString(),
            ]
        ));
    }

    public function show(int $serviceRequest, Request $request, DashboardDataService $dashboard): View
    {
        $item = DB::table('service_requests as request')
            ->join('users as student', 'student.id', '=', 'request.student_id')
            ->join('service_types as type', 'type.id', '=', 'request.service_type_id')
            ->leftJoin('users as processor', 'processor.id', '=', 'request.processed_by')
            ->where('request.id', $serviceRequest)
            ->select('request.*', 'student.name as student_name', 'student.username', 'type.name as service_name', 'processor.name as processor_name')
            ->firstOrFail();

        return view('admin.service-requests.show', array_merge(
            $dashboard->pageShell($request->user(), 'Periksa permintaan', 'Baca keperluan mahasiswa dan tentukan tindak lanjut.'),
            ['item' => $item]
        ));
    }

    public function update(int $serviceRequest, Request $request): RedirectResponse
    {
        $item = DB::table('service_requests')->where('id', $serviceRequest)->firstOrFail();
        $validated = $request->validate([
            'status' => ['required', Rule::in(['in_review', 'completed', 'rejected'])],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($validated['status'] === 'rejected' && blank($validated['admin_notes'] ?? null)) {
            throw ValidationException::withMessages([
                'admin_notes' => 'Catatan wajib diisi saat permintaan ditolak.',
            ]);
        }

        /** @var User $admin */
        $admin = $request->user();
        DB::transaction(function () use ($item, $validated, $admin): void {
            $processedAt = in_array($validated['status'], ['completed', 'rejected'], true) ? now() : null;
            DB::table('service_requests')->where('id', $item->id)->update([
                'status' => $validated['status'],
                'admin_notes' => $validated['admin_notes'] ?? null,
                'processed_by' => $admin->id,
                'processed_at' => $processedAt,
                'updated_at' => now(),
            ]);
            DB::table('notifications')->insert([
                'user_id' => $item->student_id,
                'type' => 'service_request',
                'title' => 'Pembaruan permintaan layanan',
                'message' => "Permintaan {$item->reference_number} berstatus ".str_replace('_', ' ', $validated['status']).'.',
                'data' => json_encode(['service_request_id' => $item->id]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('activity_logs')->insert([
                'user_id' => $admin->id,
                'action' => 'status_updated',
                'module' => 'service_requests',
                'description' => "Updated service request {$item->reference_number} to {$validated['status']}.",
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('admin.service-requests.show', $item->id)->with('status', 'Status permintaan diperbarui.');
    }
}
