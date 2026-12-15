<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('practical_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cohort_id')->constrained()->cascadeOnDelete();
            $table->string('name', 10);
            $table->timestamps();
            $table->unique(['cohort_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practical_groups');
    }
};
