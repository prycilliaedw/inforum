<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Dashboards\DashboardDataService;
use App\Services\Scheduling\RoomAvailabilityService;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    private const WEEKDAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    public function index(Request $request, DashboardDataService $dashboard): View
    {
        return view('admin.schedules.index', array_merge(
            $dashboard->pageShell($request->user(), 'Jadwal dan ruangan', 'Lihat jadwal kelas dan praktikum, lalu atur ruangannya.'),
            [
                'classSchedules' => $this->classSchedules()->orderByDesc('occurrence.start_at')->paginate(15, ['*'], 'class_page')->withQueryString(),
                'practicalSchedules' => $this->practicalSchedules()->orderByDesc('occurrence.start_at')->paginate(15, ['*'], 'practical_page')->withQueryString(),
                'rooms' => DB::table('rooms')->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            ]
        ));
    }

    public function create(string $type, Request $request, DashboardDataService $dashboard): View
    {
        $type = $this->scheduleType($type);
        $period = DB::table('academic_periods')->where('is_active', true)->orderByDesc('starts_on')->first();

        return view('admin.schedules.create', array_merge(
            $dashboard->pageShell($request->user(), 'Buat jadwal '.($type === 'class' ? 'kelas' : 'praktikum'), 'Pilih hari dan tanggal. Sistem akan membuat jadwal pada hari tersebut.'),
            [
                'type' => $type,
                'period' => $period,
                'instructors' => $type === 'class' ? $this->classInstructorOptions() : collect(),
                'committees' => $type === 'class' ? $this->committeeOptions() : collect(),
                'practicalAssistants' => $type === 'practical' ? $this->practicalAssistantOptions() : collect(),
                'practicalGroups' => $type === 'practical' ? $this->practicalGroupOptions() : collect(),
                'rooms' => DB::table('rooms')->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
                'weekdays' => self::WEEKDAYS,
            ]
        ));
    }

    public function store(string $type, Request $request, RoomAvailabilityService $roomAvailability): RedirectResponse
    {
        $type = $this->scheduleType($type);
        $validated = $request->validate([
            'session_type' => ['required', Rule::in(['regular', 'replacement', 'additional'])],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => ['required', 'distinct', Rule::in(self::WEEKDAYS)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'valid_from' => ['required', 'date_format:Y-m-d'],
            'valid_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
            ...($type === 'class' ? [
                'course_instructor_id' => ['required', 'integer', 'exists:course_instructors,id'],
                'class_committee_id' => ['required', 'integer', 'exists:class_committees,id'],
            ] : [
                'practical_assistant_id' => ['required', 'integer', 'exists:practical_assistants,id'],
                'practical_group_assignment_id' => ['required', 'integer', 'exists:practical_group_assignments,id'],
            ]),
        ]);
        $dates = $this->occurrenceDates($validated);

        /** @var User $admin */
        $admin = $request->user();
        $createdCount = DB::transaction(function () use ($type, $validated, $dates, $admin, $roomAvailability): int {
            $room = null;
            if (! empty($validated['room_id'])) {
                $room = DB::table('rooms')->where('id', $validated['room_id'])->lockForUpdate()->first();
                if ($room === null || ! $room->is_active) {
                    throw ValidationException::withMessages(['room_id' => 'Pilih ruangan yang masih aktif.']);
                }
            }

            if ($type === 'class') {
                [$offering, $committee] = $this->validateClassAssignment(
                    (int) $validated['course_instructor_id'],
                    (int) $validated['class_committee_id']
                );
                $this->validatePeriodRange($offering->academic_period_id, $validated);
                $seriesId = DB::table('class_schedule_series')->insertGetId([
                    'course_offering_id' => $offering->id,
                    'course_instructor_id' => $validated['course_instructor_id'],
                    'class_committee_id' => $committee->id,
                    'created_by' => $admin->id,
                    'session_type' => $validated['session_type'],
                    'days_of_week' => json_encode(array_values($validated['days_of_week'])),
                    'start_time' => $validated['start_time'].':00',
                    'end_time' => $validated['end_time'].':00',
                    'valid_from' => $validated['valid_from'],
                    'valid_until' => $validated['valid_until'],
                    'recurrence_type' => 'weekly',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $occurrenceTable = 'class_schedule_occurrences';
                $ownerColumn = 'class_schedule_occurrence_id';
            } else {
                [$practicalOffering, $assignment] = $this->validatePracticalAssignment(
                    (int) $validated['practical_assistant_id'],
                    (int) $validated['practical_group_assignment_id']
                );
                $offering = DB::table('course_offerings')->where('id', $practicalOffering->course_offering_id)->first();
                $this->validatePeriodRange($offering->academic_period_id, $validated);
                $seriesId = DB::table('practical_schedule_series')->insertGetId([
                    'practical_offering_id' => $practicalOffering->id,
                    'practical_group_assignment_id' => $assignment->id,
                    'practical_assistant_id' => $validated['practical_assistant_id'],
                    'created_by' => $admin->id,
                    'session_type' => $validated['session_type'],
                    'days_of_week' => json_encode(array_values($validated['days_of_week'])),
                    'start_time' => $validated['start_time'].':00',
                    'end_time' => $validated['end_time'].':00',
                    'valid_from' => $validated['valid_from'],
                    'valid_until' => $validated['valid_until'],
                    'recurrence_type' => 'weekly',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $occurrenceTable = 'practical_schedule_occurrences';
                $ownerColumn = 'practical_schedule_occurrence_id';
            }

            foreach ($dates as $date) {
                $startAt = $date->copy()->setTimeFromTimeString($validated['start_time'])->toDateTimeString();
                $endAt = $date->copy()->setTimeFromTimeString($validated['end_time'])->toDateTimeString();
                if ($room !== null) {
                    $roomAvailability->assertAvailable((int) $room->id, $startAt, $endAt);
                }

                $occurrenceId = DB::table($occurrenceTable)->insertGetId([
                    $type === 'class' ? 'class_schedule_series_id' : 'practical_schedule_series_id' => $seriesId,
                    'start_at' => $startAt,
                    'end_at' => $endAt,
                    'status' => 'scheduled',
                    'notes' => $validated['notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($room !== null) {
                    DB::table('room_reservations')->insert([
                        'room_id' => $room->id,
                        $ownerColumn => $occurrenceId,
                        'created_by' => $admin->id,
                        'status' => 'reserved',
                        'notes' => $validated['notes'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            DB::table('activity_logs')->insert([
                'user_id' => $admin->id,
                'action' => 'created',
                'module' => 'schedules',
                'description' => "Created {$type} schedule series {$seriesId} with ".count($dates).' occurrences.',
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            return count($dates);
        });

        return redirect()->route('admin.schedules.index')->with('status', "Jadwal berhasil dibuat dengan {$createdCount} sesi.");
    }

    public function cancel(string $type, int $occurrence, Request $request): RedirectResponse
    {
        $type = $this->scheduleType($type);
        $config = $this->scheduleConfig($type);

        DB::transaction(function () use ($type, $occurrence, $request, $config): void {
            $item = DB::table($config['occurrence_table'])->where('id', $occurrence)->lockForUpdate()->firstOrFail();
            if ($item->status !== 'scheduled') {
                throw ValidationException::withMessages(['schedule' => 'Hanya sesi terjadwal yang dapat dibatalkan.']);
            }

            DB::table($config['occurrence_table'])->where('id', $item->id)->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);
            DB::table($config['history_table'])->insert([
                $config['history_owner'] => $item->id,
                'changed_by' => $request->user()->id,
                'old_values' => json_encode(['status' => $item->status, 'start_at' => $item->start_at, 'end_at' => $item->end_at]),
                'new_values' => json_encode(['status' => 'cancelled', 'start_at' => $item->start_at, 'end_at' => $item->end_at]),
                'change_reason' => 'Dibatalkan oleh Administrasi Prodi.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('room_reservations')->where($config['reservation_owner'], $item->id)->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);
            $this->logActivity($request->user(), 'cancelled', 'schedules', "Cancelled {$type} occurrence {$item->id}.");
        });

        return redirect()->route('admin.schedules.index')->with('status', 'Sesi dan reservasi terkait berhasil dibatalkan.');
    }

    public function saveReservation(string $type, int $occurrence, Request $request, RoomAvailabilityService $roomAvailability): RedirectResponse
    {
        $type = $this->scheduleType($type);
        $config = $this->scheduleConfig($type);
        $validated = $request->validate([
            'room_id' => ['nullable', 'required_if:status,reserved', 'integer', 'exists:rooms,id'],
            'status' => ['required', Rule::in(['reserved', 'cancelled'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($type, $occurrence, $request, $validated, $config, $roomAvailability): void {
            $item = DB::table($config['occurrence_table'])->where('id', $occurrence)->lockForUpdate()->firstOrFail();
            if ($item->status !== 'scheduled') {
                throw ValidationException::withMessages(['reservation' => 'Reservasi hanya dapat diubah untuk sesi terjadwal.']);
            }

            $reservation = DB::table('room_reservations')
                ->where($config['reservation_owner'], $item->id)
                ->lockForUpdate()
                ->first();

            if ($validated['status'] === 'cancelled') {
                if ($reservation === null) {
                    throw ValidationException::withMessages(['reservation' => 'Belum ada reservasi untuk sesi ini.']);
                }

                DB::table('room_reservations')->where('id', $reservation->id)->update([
                    'status' => 'cancelled',
                    'notes' => $validated['notes'] ?? $reservation->notes,
                    'updated_at' => now(),
                ]);
                $this->logActivity($request->user(), 'reservation_cancelled', 'schedules', "Cancelled room reservation for {$type} occurrence {$item->id}.");

                return;
            }

            $room = DB::table('rooms')->where('id', $validated['room_id'])->lockForUpdate()->first();
            if ($room === null || ! $room->is_active) {
                throw ValidationException::withMessages(['room_id' => 'Pilih ruangan yang masih aktif.']);
            }
            $roomAvailability->assertAvailable((int) $room->id, $item->start_at, $item->end_at, $reservation?->id);

            $values = [
                'room_id' => $room->id,
                'status' => 'reserved',
                'notes' => $validated['notes'] ?? $reservation?->notes,
                'updated_at' => now(),
            ];
            if ($reservation === null) {
                DB::table('room_reservations')->insert(array_merge($values, [
                    $config['reservation_owner'] => $item->id,
                    'created_by' => $request->user()->id,
                    'created_at' => now(),
                ]));
            } else {
                DB::table('room_reservations')->where('id', $reservation->id)->update($values);
            }
            $this->logActivity($request->user(), 'reservation_saved', 'schedules', "Reserved room {$room->code} for {$type} occurrence {$item->id}.");
        });

        return redirect()->route('admin.schedules.index')->with('status', 'Reservasi ruangan berhasil diperbarui.');
    }

    private function classSchedules(): Builder
    {
        return DB::table('class_schedule_occurrences as occurrence')
            ->join('class_schedule_series as series', 'series.id', '=', 'occurrence.class_schedule_series_id')
            ->join('course_offerings as offering', 'offering.id', '=', 'series.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('course_instructors as instructor', 'instructor.id', '=', 'series.course_instructor_id')
            ->join('users as lecturer', 'lecturer.id', '=', 'instructor.lecturer_id')
            ->join('class_committees as committee', 'committee.id', '=', 'series.class_committee_id')
            ->join('class_sections as section', 'section.id', '=', 'committee.class_section_id')
            ->leftJoin('room_reservations as reservation', 'reservation.class_schedule_occurrence_id', '=', 'occurrence.id')
            ->leftJoin('rooms as room', 'room.id', '=', 'reservation.room_id')
            ->select('occurrence.id', 'occurrence.start_at', 'occurrence.end_at', 'occurrence.status', 'course.code as course_code', 'course.name as course_name', 'section.name as group_name', 'lecturer.name as instructor_name', 'reservation.room_id', 'reservation.status as reservation_status', 'room.code as room_code', 'room.name as room_name');
    }

    private function practicalSchedules(): Builder
    {
        return DB::table('practical_schedule_occurrences as occurrence')
            ->join('practical_schedule_series as series', 'series.id', '=', 'occurrence.practical_schedule_series_id')
            ->join('practical_offerings as practical', 'practical.id', '=', 'series.practical_offering_id')
            ->join('course_offerings as offering', 'offering.id', '=', 'practical.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('practical_group_assignments as assignment', 'assignment.id', '=', 'series.practical_group_assignment_id')
            ->join('practical_groups as group', 'group.id', '=', 'assignment.practical_group_id')
            ->join('practical_assistants as assistant', 'assistant.id', '=', 'series.practical_assistant_id')
            ->join('users as instructor', 'instructor.id', '=', 'assistant.assistant_id')
            ->leftJoin('room_reservations as reservation', 'reservation.practical_schedule_occurrence_id', '=', 'occurrence.id')
            ->leftJoin('rooms as room', 'room.id', '=', 'reservation.room_id')
            ->select('occurrence.id', 'occurrence.start_at', 'occurrence.end_at', 'occurrence.status', 'course.code as course_code', 'course.name as course_name', 'practical.name as practical_name', 'group.name as group_name', 'instructor.name as instructor_name', 'reservation.room_id', 'reservation.status as reservation_status', 'room.code as room_code', 'room.name as room_name');
    }

    private function classInstructorOptions(): Collection
    {
        return DB::table('course_instructors as instructor')
            ->join('course_offerings as offering', 'offering.id', '=', 'instructor.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('users as lecturer', 'lecturer.id', '=', 'instructor.lecturer_id')
            ->leftJoin('class_sections as section', 'section.id', '=', 'offering.class_section_id')
            ->join('academic_periods as period', 'period.id', '=', 'offering.academic_period_id')
            ->where('offering.status', 'active')
            ->where('lecturer.is_active', true)
            ->whereNotNull('offering.class_section_id')
            ->orderBy('course.code')
            ->get(['instructor.id', 'course.code', 'course.name as course_name', 'lecturer.name as lecturer_name', 'section.name as section_name', 'period.name as period_name'])
            ->map(function (object $item): object {
                return (object) [
                    'id' => $item->id,
                    'label' => implode(' | ', [$item->code, $item->course_name, $item->lecturer_name, $item->section_name, $item->period_name]),
                ];
            });
    }

    private function committeeOptions(): Collection
    {
        return DB::table('class_committees as committee')
            ->join('class_sections as section', 'section.id', '=', 'committee.class_section_id')
            ->join('cohorts as cohort', 'cohort.id', '=', 'section.cohort_id')
            ->join('academic_periods as period', 'period.id', '=', 'committee.academic_period_id')
            ->join('users as student', 'student.id', '=', 'committee.student_id')
            ->where('committee.is_active', true)
            ->orderBy('period.starts_on')
            ->get(['committee.id', 'cohort.name as cohort_name', 'section.name as section_name', 'period.name as period_name', 'student.name as student_name'])
            ->map(function (object $item): object {
                return (object) [
                    'id' => $item->id,
                    'label' => implode(' | ', [$item->cohort_name, $item->section_name, $item->period_name, $item->student_name]),
                ];
            });
    }

    private function practicalAssistantOptions(): \Illuminate\Support\Collection
    {
        return DB::table('practical_assistants as assistant')
            ->join('practical_offerings as practical', 'practical.id', '=', 'assistant.practical_offering_id')
            ->join('course_offerings as offering', 'offering.id', '=', 'practical.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('users as user', 'user.id', '=', 'assistant.assistant_id')
            ->where('offering.status', 'active')
            ->where('user.is_active', true)
            ->orderBy('course.code')
            ->get(['assistant.id', 'course.code', 'practical.name as practical_name', 'user.name as assistant_name'])
            ->map(fn (object $item): object => (object) [
                'id' => $item->id,
                'label' => implode(' | ', [$item->code, $item->practical_name, $item->assistant_name]),
            ]);
    }

    private function practicalGroupOptions(): \Illuminate\Support\Collection
    {
        return DB::table('practical_group_assignments as assignment')
            ->join('practical_offerings as practical', 'practical.id', '=', 'assignment.practical_offering_id')
            ->join('course_offerings as offering', 'offering.id', '=', 'practical.course_offering_id')
            ->join('courses as course', 'course.id', '=', 'offering.course_id')
            ->join('practical_groups as practical_group', 'practical_group.id', '=', 'assignment.practical_group_id')
            ->where('offering.status', 'active')
            ->orderBy('course.code')
            ->get(['assignment.id', 'course.code', 'practical.name as practical_name', 'practical_group.name as group_name'])
            ->map(fn (object $item): object => (object) [
                'id' => $item->id,
                'label' => implode(' | ', [$item->code, $item->practical_name, 'Kelompok '.$item->group_name]),
            ]);
    }

    private function validateClassAssignment(int $instructorId, int $committeeId): array
    {
        $instructor = DB::table('course_instructors as instructor')
            ->join('course_offerings as offering', 'offering.id', '=', 'instructor.course_offering_id')
            ->join('users as lecturer', 'lecturer.id', '=', 'instructor.lecturer_id')
            ->where('instructor.id', $instructorId)
            ->where('offering.status', 'active')
            ->where('lecturer.is_active', true)
            ->select('instructor.id as instructor_id', 'offering.id as offering_id', 'offering.academic_period_id', 'offering.class_section_id')
            ->first();
        $committee = DB::table('class_committees')->where('id', $committeeId)->where('is_active', true)->first();

        if ($instructor === null || $committee === null
            || (int) $instructor->class_section_id !== (int) $committee->class_section_id
            || (int) $instructor->academic_period_id !== (int) $committee->academic_period_id) {
            throw ValidationException::withMessages([
                'class_committee_id' => 'Komite kelas harus berasal dari kelas dan periode yang sama dengan penugasan dosen.',
            ]);
        }

        return [(object) [
            'id' => $instructor->offering_id,
            'academic_period_id' => $instructor->academic_period_id,
        ], $committee];
    }

    private function validatePracticalAssignment(int $assistantId, int $groupAssignmentId): array
    {
        $assistant = DB::table('practical_assistants as assistant')
            ->join('practical_offerings as practical', 'practical.id', '=', 'assistant.practical_offering_id')
            ->join('course_offerings as offering', 'offering.id', '=', 'practical.course_offering_id')
            ->join('users as user', 'user.id', '=', 'assistant.assistant_id')
            ->where('assistant.id', $assistantId)
            ->where('offering.status', 'active')
            ->where('user.is_active', true)
            ->select('assistant.id as assistant_id', 'practical.id as practical_offering_id', 'offering.academic_period_id')
            ->first();
        $assignment = DB::table('practical_group_assignments')->where('id', $groupAssignmentId)->first();

        if ($assistant === null || $assignment === null
            || (int) $assistant->practical_offering_id !== (int) $assignment->practical_offering_id) {
            throw ValidationException::withMessages([
                'practical_group_assignment_id' => 'Kelompok dan asisten harus terdaftar pada penawaran praktikum yang sama.',
            ]);
        }

        return [(object) [
            'id' => $assistant->practical_offering_id,
            'course_offering_id' => DB::table('practical_offerings')->where('id', $assistant->practical_offering_id)->value('course_offering_id'),
        ], $assignment];
    }

    private function validatePeriodRange(int $periodId, array $validated): void
    {
        $period = DB::table('academic_periods')->where('id', $periodId)->first();
        if ($period === null || $validated['valid_from'] < $period->starts_on || $validated['valid_until'] > $period->ends_on) {
            throw ValidationException::withMessages([
                'valid_from' => 'Rentang jadwal harus berada di dalam periode akademik penugasan.',
            ]);
        }
    }

    private function occurrenceDates(array $validated): array
    {
        $start = Carbon::parse($validated['valid_from'])->startOfDay();
        $end = Carbon::parse($validated['valid_until'])->startOfDay();
        if ($start->diffInDays($end) > 366) {
            throw ValidationException::withMessages(['valid_until' => 'Rentang jadwal berulang tidak boleh melebihi satu tahun.']);
        }

        $days = array_fill_keys($validated['days_of_week'], true);
        $dates = [];
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            if (isset($days[strtolower($date->englishDayOfWeek)])) {
                $dates[] = $date->copy();
            }
        }

        if ($dates === []) {
            throw ValidationException::withMessages(['days_of_week' => 'Tidak ada sesi pada rentang tanggal yang dipilih.']);
        }

        return $dates;
    }

    private function scheduleType(string $type): string
    {
        abort_unless(in_array($type, ['class', 'practical'], true), 404);

        return $type;
    }

    private function scheduleConfig(string $type): array
    {
        return $type === 'class' ? [
            'occurrence_table' => 'class_schedule_occurrences',
            'history_table' => 'class_schedule_histories',
            'history_owner' => 'class_schedule_occurrence_id',
            'reservation_owner' => 'class_schedule_occurrence_id',
        ] : [
            'occurrence_table' => 'practical_schedule_occurrences',
            'history_table' => 'practical_schedule_histories',
            'history_owner' => 'practical_schedule_occurrence_id',
            'reservation_owner' => 'practical_schedule_occurrence_id',
        ];
    }

    private function logActivity(User $user, string $action, string $module, string $description): void
    {
        DB::table('activity_logs')->insert([
            'user_id' => $user->id,
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
