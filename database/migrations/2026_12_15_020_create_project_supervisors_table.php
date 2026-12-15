<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('project_supervisors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('supervisor_order')->default(1);
            $table->timestamps();
            $table->unique(['project_assignment_id', 'lecturer_id'], 'project_supervisor_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_supervisors');
    }
};
