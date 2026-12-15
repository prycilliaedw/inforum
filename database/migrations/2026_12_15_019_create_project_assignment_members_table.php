<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('project_assignment_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->string('member_role', 40)->default('member');
            $table->timestamps();
            $table->unique(['project_assignment_id', 'student_id'], 'project_member_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_assignment_members');
    }
};
