<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * T4 Maintain data integrity: the database itself refuses an expiry date
 * earlier than the received date, even if a row skips Laravel's validation.
 * (expiry_date is already NOT NULL.)
 */
return new class extends Migration
{
    public function up(): void
    {
        match (DB::getDriverName()) {
            'pgsql', 'mysql', 'mariadb' => DB::statement(
                'ALTER TABLE expiry_records ADD CONSTRAINT expiry_after_received CHECK (expiry_date >= received_date)'
            ),
            'sqlite' => collect(['INSERT', 'UPDATE'])->each(fn ($event) => DB::statement(
                "CREATE TRIGGER expiry_after_received_{$event} BEFORE {$event} ON expiry_records
                 WHEN NEW.expiry_date < NEW.received_date
                 BEGIN SELECT RAISE(ABORT, 'expiry_date cannot be earlier than received_date'); END"
            )),
            default => null,
        };
    }

    public function down(): void
    {
        match (DB::getDriverName()) {
            'pgsql' => DB::statement('ALTER TABLE expiry_records DROP CONSTRAINT IF EXISTS expiry_after_received'),
            'mysql', 'mariadb' => DB::statement('ALTER TABLE expiry_records DROP CHECK expiry_after_received'),
            'sqlite' => collect(['INSERT', 'UPDATE'])->each(
                fn ($event) => DB::statement("DROP TRIGGER IF EXISTS expiry_after_received_{$event}")
            ),
            default => null,
        };
    }
};
