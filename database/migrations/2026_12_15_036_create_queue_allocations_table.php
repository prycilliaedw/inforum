<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('queue_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('queue_request_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('queue_session_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('queue_number');
            $table->decimal('priority_score', 10, 4)->nullable();
            $table->dateTime('estimated_service_at')->nullable();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['queue_session_id', 'queue_number'], 'queue_session_number_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_allocations');
    }
};
