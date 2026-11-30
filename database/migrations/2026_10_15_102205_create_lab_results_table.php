<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_results', function (Blueprint $table) {
            $table->id();

            $table->integer('parent_id')->nullable()->comment('Initial id as a parent id');

            $table->unsignedBigInteger('cust_id')->nullable();

            $table->unsignedBigInteger('purchase_order_item_id');

            $table->unsignedBigInteger('size_id')->nullable();
            $table->unsignedBigInteger('grade_id')->nullable();

            $table->longText('actual_value')->nullable();
            $table->longText('final_value')->nullable();

            $table->integer('workorder_id')->nullable()->comment('Finished Lab Test');

            $table->integer('saleorder_item_id')->nullable();

            $table->decimal('finished_material_weight', 20, 3)->nullable();

            $table->string('unit', 50)->nullable()->comment('Tons, Kgs');

            $table->integer('created_by')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_results');
    }
};
