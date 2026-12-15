<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exam_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('participant_role', 40);
            $table->timestamps();
            $table->unique(['exam_schedule_id', 'user_id'], 'exam_participant_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_participants');
    }
};
