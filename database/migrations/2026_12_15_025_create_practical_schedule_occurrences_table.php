<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $tableName = 'practical_schedule_occurrences';

        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->foreignId('practical_schedule_series_id')
                    ->constrained(indexName: 'ps_occ_series_fk')
                    ->cascadeOnDelete();
                $table->dateTime('start_at');
                $table->dateTime('end_at');
                $table->string('status', 30)->default('scheduled');
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['start_at', 'end_at', 'status'], 'ps_occ_start_idx');
            });

            return;
        }

        if (! Schema::hasColumns($tableName, [
            'id',
            'practical_schedule_series_id',
            'start_at',
            'end_at',
            'status',
            'notes',
            'created_at',
            'updated_at',
        ])) {
            throw new \RuntimeException(
                "Cannot recover {$tableName}: its existing columns do not match this migration."
            );
        }

        $foreignKey = collect(Schema::getForeignKeys($tableName))
            ->first(fn (array $foreignKey) => $foreignKey['columns'] === ['practical_schedule_series_id']);

        if ($foreignKey !== null && (
            $foreignKey['foreign_table'] !== 'practical_schedule_series'
            || $foreignKey['foreign_columns'] !== ['id']
            || strtolower($foreignKey['on_delete'] ?? '') !== 'cascade'
        )) {
            throw new \RuntimeException(
                "Cannot recover {$tableName}: its existing series foreign key has different semantics."
            );
        }

        Schema::table($tableName, function (Blueprint $table) use ($foreignKey): void {
            if ($foreignKey === null) {
                $table->foreign('practical_schedule_series_id', 'ps_occ_series_fk')
                    ->references('id')
                    ->on('practical_schedule_series')
                    ->cascadeOnDelete();
            }
        });

        if (! Schema::hasIndex($tableName, ['start_at', 'end_at', 'status'])) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->index(['start_at', 'end_at', 'status'], 'ps_occ_start_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('practical_schedule_occurrences');
    }
};
