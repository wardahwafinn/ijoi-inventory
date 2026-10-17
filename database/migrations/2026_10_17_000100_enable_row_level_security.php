<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Supabase only. Supabase exposes every table in the "public" schema through
 * its web Data API. This app talks to Postgres directly through Laravel, so we
 * turn on Row Level Security (with no policies) to block that public API.
 * Laravel connects as the "postgres" owner role, which is not affected.
 *
 * This only covers tables that exist when it runs. For a NEW table, add this
 * line at the end of your own migration's up() method:
 *     if (DB::getDriverName() === 'pgsql') DB::statement('ALTER TABLE your_table ENABLE ROW LEVEL SECURITY');
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $tables = DB::select("select tablename from pg_tables where schemaname = 'public'");

        foreach ($tables as $table) {
            DB::statement('ALTER TABLE "'.$table->tablename.'" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $tables = DB::select("select tablename from pg_tables where schemaname = 'public'");

        foreach ($tables as $table) {
            DB::statement('ALTER TABLE "'.$table->tablename.'" DISABLE ROW LEVEL SECURITY');
        }
    }
};
