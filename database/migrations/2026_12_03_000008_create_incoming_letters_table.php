<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incoming_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_number_setting_id')->nullable()->constrained('letter_number_settings')->nullOnDelete();
            $table->string('number_formatted');
            $table->unsignedInteger('number_sequence')->nullable();
            $table->string('sender');
            $table->string('subject');
            $table->string('sender_number')->nullable();
            $table->date('letter_date');
            $table->date('received_date');
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('status', 20)->default('baru');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incoming_letters');
    }
};
