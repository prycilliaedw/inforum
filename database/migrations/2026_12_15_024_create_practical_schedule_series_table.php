<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('practical_schedule_series', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practical_offering_id')->constrained()->restrictOnDelete();
            $table->foreignId('practical_group_assignment_id')->constrained()->restrictOnDelete();
            $table->foreignId('practical_assistant_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->enum('session_type', ['regular', 'replacement', 'additional'])->default('regular');
            $table->json('days_of_week')->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->date('valid_from');
            $table->date('valid_until');
            $table->string('recurrence_type', 20)->default('weekly');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practical_schedule_series');
    }
};
