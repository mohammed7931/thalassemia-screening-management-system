<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Fix lab_samples only if needed
        if (!Schema::hasColumn('lab_samples', 'screening_request_id')) {

            if (DB::table('lab_samples')->exists()) {
                throw new \RuntimeException(
                    'lab_samples must be empty before correction.'
                );
            }

            Schema::table('lab_samples', function (Blueprint $table) {

                $table->foreignId('screening_request_id')
                    ->unique()
                    ->constrained('screening_requests')
                    ->restrictOnDelete();

                $table->string('sample_type')
                    ->default('blood');

                $table->foreignId('collected_by')
                    ->constrained('users')
                    ->restrictOnDelete();

                $table->timestamp('collected_at');

                $table->text('notes')->nullable();
            });
        }

        // Fix lab_results only if needed
        if (!Schema::hasColumn('lab_results', 'screening_request_id')) {

            if (DB::table('lab_results')->exists()) {
                throw new \RuntimeException(
                    'lab_results must be empty before correction.'
                );
            }

            Schema::table('lab_results', function (Blueprint $table) {

                $table->foreignId('screening_request_id')
                    ->constrained('screening_requests')
                    ->restrictOnDelete();

                $table->string('test_item');

                $table->string('unit')->nullable();

                $table->enum('result', [
                    'positive',
                    'negative'
                ])->nullable();

                $table->foreignId('entered_by')
                    ->constrained('users')
                    ->restrictOnDelete();
            });
        }

        // Verify the final schema
        if (
            !Schema::hasColumns('lab_samples', [
                'screening_request_id',
                'sample_type',
                'collected_by',
                'collected_at',
                'notes',
            ]) ||
            !Schema::hasColumns('lab_results', [
                'screening_request_id',
                'test_item',
                'unit',
                'result',
                'entered_by',
            ])
        ) {
            throw new \RuntimeException(
                'Lab table schema is incomplete.'
            );
        }
    }

    public function down(): void
    {
        // Compatibility migration.
        // Keep existing columns to avoid deleting
        // columns created by the original migrations.
    }
};