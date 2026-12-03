<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_results', function (Blueprint $table) {

            $table->id();

            $table->foreignId('screening_request_id')
                ->constrained('screening_requests')
                ->restrictOnDelete();

            $table->string('test_item');

            $table->string('unit')->nullable();

            $table->enum('result', [
                'positive',
                'negative',
            ])->nullable();

            $table->foreignId('entered_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_results');
    }
};