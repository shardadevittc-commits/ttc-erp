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
        Schema::create('grade', function (Blueprint $table) {

            $table->bigIncrements('gid');

            $table->string('grade', 255);
            $table->string('gradedesc', 255)->nullable();
            $table->tinyInteger('gradetype')->default(0);

            // Chemical Composition
            $chemicalFields = [
                'cval', 'mnval', 'sival', 'sval', 'pval',
                'alval', 'crval', 'moval', 'cuval', 'nival',
                'vval', 'tival', 'wval', 'bval', 'znval', 'feval'
            ];

            foreach ($chemicalFields as $field) {
                $table->decimal($field . '_min', 12, 4)->nullable();
                $table->decimal($field . '_max', 12, 4)->nullable();
            }

            // Mechanical Properties
            $mechanicalFields = ['ts', 'ys', 'el', 'hns'];

            foreach ($mechanicalFields as $field) {
                $table->decimal($field . '_min', 12, 4)->nullable();
                $table->decimal($field . '_max', 12, 4)->nullable();
            }

            // Mechanical Values
            $table->string('hardness', 20)->nullable();
            $table->string('ts', 255)->nullable();
            $table->string('ys', 255)->nullable();
            $table->string('el', 255)->nullable();

            // Thickness
            foreach (['a', 'b', 'c', 'd'] as $field) {
                $table->string($field . '_thick', 255)->nullable();
                $table->string($field . '_thin', 255)->nullable();
            }

            // Other Properties
            $table->string('decarb', 255)->nullable();
            $table->string('grain_size', 255)->nullable();
            $table->string('micro_structure', 255)->nullable();

            // Gas Values
            $table->string('h2', 255)->nullable();
            $table->string('o2', 255)->nullable();
            $table->string('n2', 255)->nullable();

            // Tests
            $table->string('macro_test', 255)->nullable();
            $table->string('step_down_test', 255)->nullable();

            $table->boolean('spark_test')->default(0);
            $table->boolean('ultrasonic_test')->default(0);
            $table->boolean('anti_mixup_test')->default(0);

            $table->string('color_code', 20)->nullable();

            // Audit Fields
            $table->dateTime('createdon')->nullable();
            $table->unsignedBigInteger('createdby')->nullable();
            $table->dateTime('modifiedon')->nullable();
            $table->unsignedBigInteger('modifiedby')->nullable();

            // Primary Key & Index
            $table->primary('gid');
            $table->index('grade', 'grade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
