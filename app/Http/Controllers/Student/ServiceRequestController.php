<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceRequestController extends Controller
{
    public function index(Request $request, DashboardDataService $dashboard): View
    {
        $requests = DB::table('service_requests as request')
            ->join('service_types as type', 'type.id', '=', 'request.service_type_id')
            ->where('request.student_id', $request->user()->id)
            ->select('request.*', 'type.name as service_name')
            ->orderByDesc('request.created_at')
            ->paginate(15)
            ->withQueryString();

        return view('student.service-requests.index', array_merge(
            $dashboard->pageShell($request->user(), 'Layanan saya', 'Ajukan layanan akademik dan periksa perkembangannya.'),
            ['requests' => $requests]
        ));
    }

    public function create(Request $request, DashboardDataService $dashboard): View
    {
        return view('student.service-requests.create', array_merge(
            $dashboard->pageShell($request->user(), 'Ajukan layanan', 'Pilih jenis layanan dan jelaskan keperluan Anda.'),
            ['serviceTypes' => DB::table('service_types')->where('is_active', true)->orderBy('name')->get(['id', 'name'])]
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service_type_id' => [
                'required',
                'integer',
                Rule::exists('service_types', 'id')->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
            'purpose' => ['required', 'string', 'max:5000'],
        ]);
        /** @var User $student */
        $student = $request->user();
        $reference = $this->referenceNumber();

        $id = DB::transaction(function () use ($validated, $student, $reference): int {
            $id = DB::table('service_requests')->insertGetId([
                'service_type_id' => $validated['service_type_id'],
                'student_id' => $student->id,
                'reference_number' => $reference,
                'purpose' => $validated['purpose'],
                'status' => 'submitted',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('activity_logs')->insert([
                'user_id' => $student->id,
                'action' => 'submitted',
                'module' => 'service_requests',
                'description' => "Submitted service request {$reference}.",
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            return $id;
        });

        return redirect()->route('student.service-requests.show', $id)->with('status', "Permintaan dikirim dengan referensi {$reference}.");
    }

    public function show(int $serviceRequest, Request $request, DashboardDataService $dashboard): View
    {
        $item = DB::table('service_requests as request')
            ->join('service_types as type', 'type.id', '=', 'request.service_type_id')
            ->where('request.id', $serviceRequest)
            ->where('request.student_id', $request->user()->id)
            ->select('request.*', 'type.name as service_name')
            ->first();

        abort_if($item === null, 404);

        return view('student.service-requests.show', array_merge(
            $dashboard->pageShell($request->user(), 'Detail permintaan', 'Riwayat dan status permintaan layanan Anda.'),
            ['item' => $item]
        ));
    }

    private function referenceNumber(): string
    {
        do {
            $reference = 'SR-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (DB::table('service_requests')->where('reference_number', $reference)->exists());

        return $reference;
    }
}
