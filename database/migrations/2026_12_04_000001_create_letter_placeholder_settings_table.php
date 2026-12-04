<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_placeholder_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('label')->nullable();
            $table->string('hint')->nullable();
            $table->string('filled_by', 20)->default('admin');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_placeholder_settings');
    }
};
