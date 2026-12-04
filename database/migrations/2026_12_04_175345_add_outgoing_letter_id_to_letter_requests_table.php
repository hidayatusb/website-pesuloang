<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letter_requests', function (Blueprint $table) {
            $table->foreignId('outgoing_letter_id')
                ->nullable()
                ->after('letter_template_id')
                ->constrained('outgoing_letters')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('letter_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('outgoing_letter_id');
        });
    }
};
