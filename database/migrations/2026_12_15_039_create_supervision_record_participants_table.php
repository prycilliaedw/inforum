<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('supervision_record_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supervision_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->string('participation_type', 30)->default('attended');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['supervision_record_id', 'student_id'], 'supervision_participant_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supervision_record_participants');
    }
};
