<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabResult extends Model
{
    protected $table = 'lab_results';

    protected $fillable = [
        'parent_id',
        'vehicle_id',
        'weight_id',
        'formlist',
        'cust_id',
        'purchase_order_item_id',
        'size_id',
        'grade_id',
        'grade_category_id',
        'property_id',
        'actual_value',
        'min_value',
        'max_value',
        'final_value',
        'workorder_id',
        'saleorder_item_id',
        'finished_material_weight',
        'created_by',
    ];

    // protected $casts = [
    //     'formlist' => 'array',
    //     'actual_value' => 'decimal:4',
    //     'final_value' => 'decimal:4',
    // ];

    public function grade()
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }

    public function category()
    {
        return $this->belongsTo(
            GradeCategory::class,
            'grade_category_id'
        );
    }

    public function property()
    {
        return $this->belongsTo(
            GradeProperty::class,
            'property_id'
        );
    }

    public function initialLab()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function finishedLabs()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function purchaseOrderItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }

    public function workOrderProcess()
    {
        return $this->belongsTo(WorkOrderProcess::class, 'workorder_id');
    }

    public function saleOrderItem()
    {
        return $this->belongsTo(SaleOrderItem::class, 'saleorder_item_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
