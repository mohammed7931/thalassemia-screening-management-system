<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_samples', function (Blueprint $table) {

            $table->id();

            $table->foreignId('screening_request_id')
                ->unique()
                ->constrained('screening_requests')
                ->restrictOnDelete();

            $table->string('sample_type')->default('blood');

            $table->foreignId('collected_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('collected_at');

            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_samples');
    }
};