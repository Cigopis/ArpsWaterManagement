<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('water_tariff_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('tier1_limit', 10, 2)->default(10.00);
            $table->unsignedInteger('tier1_rate')->default(8800);
            $table->decimal('tier2_limit', 10, 2)->default(10.00);
            $table->unsignedInteger('tier2_rate')->default(8800);
            $table->unsignedInteger('tier3_rate')->default(12500);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('water_tariff_settings');
    }
};
