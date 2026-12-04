<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_template_id')->constrained('letter_templates')->cascadeOnDelete();
            $table->string('tracking_code', 40)->unique();
            $table->string('applicant_name');
            $table->string('applicant_nik', 30)->nullable();
            $table->string('applicant_phone', 30)->nullable();
            $table->string('applicant_email')->nullable();
            $table->string('subject')->nullable();
            $table->json('placeholder_values')->nullable();
            $table->string('status', 20)->default('diproses');
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_requests');
    }
};
