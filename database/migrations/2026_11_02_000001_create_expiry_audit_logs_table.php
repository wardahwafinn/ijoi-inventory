<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Accountability for the expiry module: one row per allowed change
 * (created / updated / deleted), saved with the user and the time.
 * Rows are only ever added, never edited.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expiry_audit_logs', function (Blueprint $table) {
            $table->id();
            // Kept when the record is deleted, so the "deleted" entry stays readable.
            $table->foreignId('expiry_record_id')->nullable()->constrained()->nullOnDelete();
            $table->string('batch_number', 30);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 20); // created | updated | deleted
            $table->json('details')->nullable(); // {"field": [old, new]} for updates
            $table->timestamp('created_at')->useCurrent()->index();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE expiry_audit_logs ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('expiry_audit_logs');
    }
};
