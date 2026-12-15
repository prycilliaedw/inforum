<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Exactly one schedule owner must be assigned to every room reservation.
        DB::statement("
            ALTER TABLE room_reservations
            ADD CONSTRAINT room_reservations_exactly_one_owner
            CHECK (
                (class_schedule_occurrence_id IS NOT NULL) +
                (practical_schedule_occurrence_id IS NOT NULL) +
                (exam_schedule_id IS NOT NULL) = 1
            )
        ");

        // The target type must match exactly one corresponding target FK.
        DB::statement("
            ALTER TABLE announcement_targets
            ADD CONSTRAINT announcement_targets_valid_target
            CHECK (
                (target_type = 'all_students'
                    AND cohort_id IS NULL AND class_section_id IS NULL
                    AND practical_group_id IS NULL AND project_assignment_id IS NULL
                    AND student_id IS NULL)
                OR
                (target_type = 'cohort'
                    AND cohort_id IS NOT NULL AND class_section_id IS NULL
                    AND practical_group_id IS NULL AND project_assignment_id IS NULL
                    AND student_id IS NULL)
                OR
                (target_type = 'class_section'
                    AND cohort_id IS NULL AND class_section_id IS NOT NULL
                    AND practical_group_id IS NULL AND project_assignment_id IS NULL
                    AND student_id IS NULL)
                OR
                (target_type = 'practical_group'
                    AND cohort_id IS NULL AND class_section_id IS NULL
                    AND practical_group_id IS NOT NULL AND project_assignment_id IS NULL
                    AND student_id IS NULL)
                OR
                (target_type = 'project_assignment'
                    AND cohort_id IS NULL AND class_section_id IS NULL
                    AND practical_group_id IS NULL AND project_assignment_id IS NOT NULL
                    AND student_id IS NULL)
                OR
                (target_type = 'student'
                    AND cohort_id IS NULL AND class_section_id IS NULL
                    AND practical_group_id IS NULL AND project_assignment_id IS NULL
                    AND student_id IS NOT NULL)
            )
        ");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE announcement_targets DROP CHECK announcement_targets_valid_target");
        DB::statement("ALTER TABLE room_reservations DROP CHECK room_reservations_exactly_one_owner");
    }
};
