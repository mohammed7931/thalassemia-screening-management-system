<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {

            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('screening_request_id')
                ->nullable()
                ->constrained('screening_requests')
                ->restrictOnDelete();

            $table->foreignId('patient_id')
                ->nullable()
                ->constrained('patients')
                ->restrictOnDelete();

            $table->string('action')->index();

            $table->string('old_status')->nullable();

            $table->string('new_status')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};