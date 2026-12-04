<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_number_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('direction', 20);
            $table->string('code', 50)->nullable();
            $table->string('format');
            $table->string('reset_every', 20)->default('yearly');
            $table->unsignedTinyInteger('pad_length')->default(3);
            $table->unsignedInteger('last_number')->default(0);
            $table->unsignedSmallInteger('period_year')->nullable();
            $table->unsignedTinyInteger('period_month')->nullable();
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['direction', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_number_settings');
    }
};
