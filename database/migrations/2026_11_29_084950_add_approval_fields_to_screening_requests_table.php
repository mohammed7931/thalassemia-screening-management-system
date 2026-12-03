<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('screening_requests', function (Blueprint $table) {

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('approved_at')->nullable();

            $table->foreignId('held_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('held_at')->nullable();

            $table->text('hold_reason')->nullable();

            $table->string('previous_status')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('screening_requests', function (Blueprint $table) {

            $table->dropConstrainedForeignId('approved_by');
            $table->dropConstrainedForeignId('held_by');

            $table->dropColumn([
                'approved_at',
                'held_at',
                'hold_reason',
                'previous_status',
            ]);
        });
    }
};