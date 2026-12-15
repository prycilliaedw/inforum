<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('announcement_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->enum('target_type', ['all_students', 'cohort', 'class_section', 'practical_group', 'project_assignment', 'student']);
            $table->foreignId('cohort_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('class_section_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('practical_group_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('project_assignment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->index(['announcement_id', 'target_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_targets');
    }
};
