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
        Schema::create('compliance_inspections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workorder_id')->unique();

            $table->boolean('rust_free')->nullable();
            $table->boolean('burr_free')->nullable();
            $table->boolean('crack_free')->nullable();
            $table->boolean('smooth_finish')->nullable();
            $table->boolean('oil_coated')->nullable();
            $table->boolean('proper_bundling')->nullable();
            $table->boolean('visual_status')->default(false);

            $table->boolean('bundle_tagging')->nullable();
            $table->boolean('heat_number_tagging')->nullable();
            $table->boolean('rust_protection')->nullable();
            $table->boolean('end_protection')->nullable();
            $table->boolean('proper_packing')->nullable();
            $table->boolean('export_packing')->nullable();
            $table->boolean('packaging_status')->default(false);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compliance_inspections');
    }
};
