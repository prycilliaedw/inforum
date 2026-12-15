
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('project_type_id')
                ->constrained('project_types')
                ->restrictOnDelete();

            $table->foreignId('academic_period_id')
                ->constrained('academic_periods')
                ->restrictOnDelete();

            $table->string('title', 200);

            $table->enum('project_mode', [
                'individual',
                'group'
            ])->default('individual');

            $table->string('status', 30)->default('active');

            $table->timestamps();

            // Short index name to comply with MySQL's 64-character limit.
            $table->index(
                ['project_type_id', 'academic_period_id', 'status'],
                'project_assignment_scope_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_assignments');
    }
};
