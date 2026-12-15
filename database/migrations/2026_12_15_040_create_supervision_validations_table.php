<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('supervision_validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supervision_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('version_number');
            $table->string('status', 30)->default('pending_student_response');
            $table->timestamp('validated_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['supervision_record_id', 'version_number'], 'supervision_validation_version_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supervision_validations');
    }
};
