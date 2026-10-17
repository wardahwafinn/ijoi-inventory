<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Monitoring Product Expiration Dates module (Wardah).
 * One row = one batch of a perishable ingredient with its expiry date.
 * The expiry status (Safe / Expiring soon / Expired) is NOT stored - it is
 * calculated from expiry_date so it is always up to date.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expiry_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->string('batch_number', 30)->unique();
            $table->decimal('quantity', 10, 2);
            $table->string('unit', 20);
            $table->date('received_date');
            $table->date('expiry_date')->index();
            $table->string('storage_location', 30);
            $table->string('inventory_status', 20)->default('active'); // active | used | discarded
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expiry_records');
    }
};
