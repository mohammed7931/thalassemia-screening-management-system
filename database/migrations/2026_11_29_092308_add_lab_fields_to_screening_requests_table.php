<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('screening_requests', function (Blueprint $table) {

            $table->foreignId('lab_accepted_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('lab_accepted_at')->nullable();

            $table->foreignId('results_finalized_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('results_finalized_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('screening_requests', function (Blueprint $table) {

            $table->dropConstrainedForeignId('lab_accepted_by');
            $table->dropConstrainedForeignId('results_finalized_by');

            $table->dropColumn([
                'lab_accepted_at',
                'results_finalized_at',
            ]);
        });
    }
};