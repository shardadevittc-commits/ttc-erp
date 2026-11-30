<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_results', function (Blueprint $table) {
            $table->longText('final_value')->nullable()->change();
        });
    }

    public function down(): void
    {
        $containsStructuredValues = DB::table('lab_results')
            ->whereNotNull('final_value')
            ->pluck('final_value')
            ->contains(fn ($value) => !is_numeric($value));

        if ($containsStructuredValues) {
            throw new RuntimeException(
                'Cannot change final_value back to a decimal while structured Finished Lab values exist.'
            );
        }

        Schema::table('lab_results', function (Blueprint $table) {
            $table->decimal('final_value', 15, 4)->nullable()->change();
        });
    }
};
