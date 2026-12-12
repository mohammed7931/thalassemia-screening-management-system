<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('screening_requests', function (Blueprint $table) {
            $table->unsignedTinyInteger('exemption_percent')->default(0);
            $table->decimal('exemption_amount', 8, 2)->default(0);
            $table->string('exemption_reason', 500)->nullable();
            $table->foreignId('exempted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('exempted_at')->nullable();
        });
        // Preserve any full exemptions created by the first update.
        DB::table('payments')->where('payment_method', 'fee_exemption')->chunkById(100, function ($payments) {
            foreach ($payments as $payment) {
                DB::table('screening_requests')->where('id', $payment->screening_request_id)->update([
                    'exemption_percent' => 100,
                    'exemption_amount' => DB::raw('fee'),
                    'exemption_reason' => $payment->exemption_reason,
                    'exempted_by' => $payment->confirmed_by,
                    'exempted_at' => $payment->confirmed_at,
                ]);
            }
        });
    }
    public function down(): void
    {
        // Do not silently discard real discounts on rollback.
        if (DB::table('screening_requests')->where('exemption_percent', '>', 0)->exists()) {
            throw new \RuntimeException('Cannot roll back exemption fields while exemptions exist. Restore a verified backup instead.');
        }
        Schema::table('screening_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exempted_by');
            $table->dropColumn(['exemption_percent', 'exemption_amount', 'exemption_reason', 'exempted_at']);
        });
    }
};
