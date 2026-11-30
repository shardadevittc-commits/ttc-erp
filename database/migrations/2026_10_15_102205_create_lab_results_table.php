
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_results', function (Blueprint $table) {

            $table->bigIncrements('id');

            // Initial Lab ID (parent record)
            $table->integer('parent_id')->nullable()
                ->comment('Initial lab ID as parent');

            $table->unsignedBigInteger('cust_id')->nullable();

            $table->unsignedBigInteger('purchase_order_item_id');

            $table->unsignedBigInteger('size_id')->nullable();

            $table->unsignedBigInteger('grade_id')->nullable();

            $table->longText('grade_category_id')
                ->nullable();

            $table->longText('property_id')
                ->nullable();

            $table->longText('actual_value')
                ->nullable();

            $table->longText('min_value')
                ->nullable();

            $table->longText('max_value')
                ->nullable();

            // Finished Lab Work Order
            $table->integer('workorder_id')
                ->nullable()
                ->comment('Finished Lab Test');

            $table->integer('saleorder_item_id')
                ->nullable();

            // Production finished quantity
            $table->decimal('finished_material_weight', 20, 3)
                ->nullable();

            $table->integer('created_by')->nullable();

            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_results');
    }
};
