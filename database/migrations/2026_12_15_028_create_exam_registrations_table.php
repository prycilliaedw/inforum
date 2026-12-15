<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exam_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_assignment_id')->constrained()->restrictOnDelete();
            $table->enum('exam_type', ['capstone_defense', 'internship_defense', 'proposal_seminar', 'result_seminar', 'thesis_defense']);
            $table->string('documents_status', 30)->default('pending');
            $table->timestamp('documents_complete_at')->nullable();
            $table->foreignId('documents_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_registrations');
    }
};
