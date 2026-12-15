<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('course_instructors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_offering_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained('users')->restrictOnDelete();
            $table->enum('teaching_period', ['pre_midterm', 'post_midterm', 'full_semester'])->default('full_semester');
            $table->timestamps();
            $table->unique(['course_offering_id', 'lecturer_id', 'teaching_period'], 'course_instructor_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_instructors');
    }
};
