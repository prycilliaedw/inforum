<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('queue_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('queue_session_id')->constrained()->cascadeOnDelete();
            $table->enum('request_type', ['individual', 'project_group']);
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('project_assignment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->default('registered');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['queue_session_id', 'student_id'], 'queue_session_student_unique');
            $table->unique(['queue_session_id', 'project_assignment_id'], 'queue_session_project_unique');
            $table->unique(['id', 'queue_session_id'], 'queue_request_id_session_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_requests');
    }
};
