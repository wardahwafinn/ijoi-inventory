<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shared table: owned by the Stock Levels module (Farid).
 * Kept minimal so the Expiry module can link to it - Farid can add columns
 * in a NEW migration (don't edit this one after it has been pushed).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('unit', 20);                      // kg, L, pcs, ...
            $table->decimal('quantity', 10, 2)->default(0);  // current stock
            $table->decimal('reorder_level', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredients');
    }
};
