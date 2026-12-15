
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_committees', function (Blueprint $table) {
            $table->id();

            $table->foreignId('class_section_id')
                ->constrained('class_sections')
                ->cascadeOnDelete();

            $table->foreignId('academic_period_id')
                ->constrained('academic_periods')
                ->restrictOnDelete();

            $table->foreignId('student_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Short index name to comply with MySQL's 64-character limit.
            $table->index(
                ['class_section_id', 'academic_period_id', 'is_active'],
                'class_committee_scope_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_committees');
    }
};
