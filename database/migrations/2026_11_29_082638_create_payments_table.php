<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {

            $table->id();

            $table->foreignId('screening_request_id')
                  ->unique()
                  ->constrained('screening_requests')
                  ->restrictOnDelete();

            $table->decimal('amount', 8, 2);

            $table->string('payment_method')
                  ->default('bank_transfer');

            $table->foreignId('confirmed_by')
                  ->constrained('users')
                  ->restrictOnDelete();

            $table->timestamp('confirmed_at');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};