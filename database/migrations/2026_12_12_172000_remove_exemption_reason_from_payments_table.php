<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('exemption_reason');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('exemption_reason', 500)->nullable();
        });

        DB::statement("
            UPDATE payments
            SET exemption_reason = (
                SELECT screening_requests.exemption_reason
                FROM screening_requests
                WHERE screening_requests.id = payments.screening_request_id
            )
            WHERE payment_method = 'fee_exemption'
        ");
    }
};