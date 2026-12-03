<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('screening_requests', function (Blueprint $table) {

            $table->foreignId('report_issued_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('report_issued_at')
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('screening_requests', function (Blueprint $table) {

            $table->dropForeign(['report_issued_by']);

            $table->dropColumn([
                'report_issued_by',
                'report_issued_at'
            ]);
        });
    }
};