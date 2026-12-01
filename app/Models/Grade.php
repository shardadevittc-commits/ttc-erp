<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

use App\Models\User;
use App\Models\Product;
use App\Models\SaleOrderItem;

class Grade extends Model
{
    use SoftDeletes;

    protected $table = 'grade';

    protected $primaryKey = 'id';

    protected $fillable = [
        'grade',
        'gradedesc',
        'gradetype',

        // Chemical Composition
        'cval_min',
        'cval_max',
        'mnval_min',
        'mnval_max',
        'sival_min',
        'sival_max',
        'sval_min',
        'sval_max',
        'pval_min',
        'pval_max',
        'alval_min',
        'alval_max',
        'crval_min',
        'crval_max',
        'moval_min',
        'moval_max',
        'cuval_min',
        'cuval_max',
        'nival_min',
        'nival_max',
        'vval_min',
        'vval_max',
        'tival_min',
        'tival_max',
        'wval_min',
        'wval_max',
        'bval_min',
        'bval_max',
        'znval_min',
        'znval_max',
        'feval_min',
        'feval_max',

        // Mechanical Properties
        'ts_min',
        'ts_max',
        'ys_min',
        'ys_max',
        'el_min',
        'el_max',
        'hns_min',
        'hns_max',

        'hardness',
        'ts',
        'ys',
        'el',

        // Thickness
        'a_thick',
        'a_thin',
        'b_thick',
        'b_thin',
        'c_thick',
        'c_thin',
        'd_thick',
        'd_thin',

        // Other Properties
        'decarb',
        'grain_size',
        'micro_structure',

        // Gas Values
        'h2',
        'o2',
        'n2',

        // Tests
        'macro_test',
        'step_down_test',
        'spark_test',
        'ultrasonic_test',
        'anti_mixup_test',

        'color_code',

        // Audit Fields
        'created_at',
        'created_by',
        'updated_at',
        'deleted_at',
    ];


    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'grade_id');
    }

    public function saleOrderItems(): HasMany
    {
        return $this->hasMany(SaleOrderItem::class, 'grade_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(GradeReaction::class, 'grade_id');
    }

}
