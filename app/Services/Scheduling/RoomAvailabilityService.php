<?php

namespace App\Services\Scheduling;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoomAvailabilityService
{
    public function assertAvailable(int $roomId, string $startAt, string $endAt, ?int $exceptReservation = null): void
    {
        $query = DB::table('room_reservations as reservation')
            ->leftJoin('class_schedule_occurrences as class_occurrence', 'class_occurrence.id', '=', 'reservation.class_schedule_occurrence_id')
            ->leftJoin('practical_schedule_occurrences as practical_occurrence', 'practical_occurrence.id', '=', 'reservation.practical_schedule_occurrence_id')
            ->leftJoin('exam_schedules as exam_schedule', 'exam_schedule.id', '=', 'reservation.exam_schedule_id')
            ->where('reservation.room_id', $roomId)
            ->where('reservation.status', 'reserved')
            ->whereRaw("COALESCE(class_occurrence.status, practical_occurrence.status, exam_schedule.status) NOT IN ('cancelled', 'canceled')")
            ->whereRaw('COALESCE(class_occurrence.start_at, practical_occurrence.start_at, exam_schedule.start_at) < ?', [$endAt])
            ->whereRaw('COALESCE(class_occurrence.end_at, practical_occurrence.end_at, exam_schedule.end_at) > ?', [$startAt]);

        if ($exceptReservation !== null) {
            $query->where('reservation.id', '!=', $exceptReservation);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'room_id' => 'Ruangan sudah memiliki reservasi pada rentang waktu yang bertumpang tindih.',
            ]);
        }
    }
}
