
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_reports', function (Blueprint $table) {
            $table->id();

            // Report information
            $table->string('report_name');
            $table->string('report_type');

            // Optional inventory category
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete();

            // Selected date range
            $table->date('date_from');
            $table->date('date_to');

            // Report sections
            $table->boolean('include_current_stock')->default(false);
            $table->boolean('include_low_stock')->default(false);
            $table->boolean('include_expiry')->default(false);
            $table->boolean('include_supplier_orders')->default(false);

            // Report creator
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Optional generated report snapshot
            $table->json('report_data')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_reports');
    }
};
