<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('practical_group_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practical_offering_id')->constrained()->cascadeOnDelete();
            $table->foreignId('practical_group_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['practical_offering_id', 'practical_group_id'], 'practical_group_assignment_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practical_group_assignments');
    }
};
