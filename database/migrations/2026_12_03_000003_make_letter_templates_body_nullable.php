<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE letter_templates MODIFY body LONGTEXT NULL');

            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE letter_templates ALTER COLUMN body DROP NOT NULL');
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::table('letter_templates')->whereNull('body')->update(['body' => '']);
            DB::statement('ALTER TABLE letter_templates MODIFY body LONGTEXT NOT NULL');

            return;
        }

        if ($driver === 'pgsql') {
            DB::table('letter_templates')->whereNull('body')->update(['body' => '']);
            DB::statement('ALTER TABLE letter_templates ALTER COLUMN body SET NOT NULL');
        }
    }
};
