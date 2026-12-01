<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplianceInspection extends Model
{
    protected $fillable = [
        'workorder_id',
        'rust_free',
        'burr_free',
        'crack_free',
        'smooth_finish',
        'oil_coated',
        'proper_bundling',
        'visual_status',
        'bundle_tagging',
        'heat_number_tagging',
        'rust_protection',
        'end_protection',
        'proper_packing',
        'export_packing',
        'packaging_status',
    ];
}
