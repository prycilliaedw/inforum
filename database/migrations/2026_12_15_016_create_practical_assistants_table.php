<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('practical_assistants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practical_offering_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assistant_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['practical_offering_id', 'assistant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practical_assistants');
    }
};
