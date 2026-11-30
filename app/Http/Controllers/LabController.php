<?php

namespace App\Http\Controllers;

use App\Models\Size;
use App\Models\Grade;
use App\Models\GradeReaction;
use App\Models\Customer;
use App\Models\Weight;
use App\Models\PurchaseOrderItem;
use App\Models\UnloadWeight;
use App\Models\PurchaseOrderitemReceiving;
use App\Models\LabResult;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LabController extends Controller
{
    /*public function index(Request $request)
    {
        $unloadWeights = UnloadWeight::all();
        //echo"<pre>";print_r($unloadWeights->toArray());die;
        $unloaderData = [];

        foreach ($unloadWeights as $unloadWeight) {

            $vehicleId = $unloadWeight->vehicle_id;
            $customerId = $unloadWeight->cust_id;
            $poItemId = $unloadWeight->purchase_order_item_id;

            $weighRecord = Weight::where('vehicle_id', $vehicleId)->where('cust_id', $customerId)->first();

            $labTest = PurchaseOrderitemReceiving::where('vehical_id',$vehicleId)->where('customer_id', $customerId)
                    ->where('purchase_order_item_id', $poItemId)
                    ->where('lab_test', '1')->first();

            if (!$labTest) { continue; }

            $item = PurchaseOrderItem::find($poItemId);

            if (!$item) { continue; }

            $workorder = DB::table('work_orders_and_process')->where('po_item_id', $poItemId)->first();

            $sizeName = Size::where('id', $item->size_id)->value('size_name');

            $grade = Grade::find($item->grade_id);

            $customerName = Customer::where('id', $item->cust_id)->value('company_name');

            $productionId = $workorder->id ?? null;

            $savedResults = LabResult::where('purchase_order_item_id', $item->id)->get()->keyBy('property_id');
            pr($savedResults);die;
            $gradeReactions = GradeReaction::with(['property.gradeCategory','category'])->where('grade_id', $item->grade_id)->get();

            $gradeProperties = $gradeReactions->map(
                function ($reaction) use ($savedResults) {
                    $property = $reaction->property;
                    $saved = $savedResults->get($reaction->property_id);
                    return [
                        'category_id'   => $reaction->grade_category_id ?? $property?->category_id,
                        'category_name' => $reaction->category?->name ?? $property?->gradeCategory?->name ?? 'Other',
                        'property_id'   => $reaction->property_id,'property_name' => $property?->name ?? '-',
                        'unit'          => $property?->unit ?? '',
                        'min_value'     => $reaction->min_value,
                        'max_value'     => $reaction->max_value,
                        'actual_value'  => $saved?->actual_value,
                        'final_value'   => $saved?->final_value,
                    ];
                }
            )->values()->all();

            $unloaderData[] = [
                'unload_weight_id'          => $unloadWeight->id,
                'vehicle_id'                => $vehicleId,
                'weight_id'                 => $weighRecord?->id,
                'customer_id'               => $item->cust_id,
                'cust_id'                   => $item->cust_id,
                'customer_name'             => $customerName ?? '-',
                'purchase_order_item_id'    => $item->id,
                'production_id'             => $productionId,
                'po_item_qty'               => $item->qty ?? 0,
                'received_qty'              => $unloadWeight->received_qty ?? 0,
                'production_used_qty'       => $workorder->material_send_for_work ?? 'null',
                'order_price'               => $item->rate ?? 0,
                'received_price'            => $unloadWeight->received_price ?? 0,
                'size_id'                   => $item->size_id,
                'size_name'                 => $sizeName ?? '-',
                'grade_id'                  => $item->grade_id,
                'grade_name'                => $grade?->grade_name ?? '-',
                'furnance_heat_no'          => $labTest?->furnance_heat_no,
                'genrated_heat_no'          => $labTest?->genrated_heat_no,
                'lab_test'                  => $labTest?->lab_test,
                'item_remarks'              => $item->remarks,
                'formlist'                  => $weighRecord?->formlist,
                'grade_reactions'           => $gradeProperties,
                'created_at'                => $unloadWeight->created_at,
                'updated_at'                => $unloadWeight->updated_at,
                'formlist'                  => $unloadWeight->formlist,
            ];
        }
        //pr($unloaderData);die;
        return view('lab.index', compact('unloaderData'));
    }*/



    public function index(Request $request)
    {
        $unloadWeights = UnloadWeight::all();

        $unloaderData = [];

        /*
        |--------------------------------------------------------------------------
        | New Grade Table Field Mapping
        |--------------------------------------------------------------------------
        | property_key => [property name, min column, max column, unit]
        |--------------------------------------------------------------------------
        */

        $gradePropertyMap = [

            // Chemical Composition
            'cval'  => ['C',  'cval_min',  'cval_max',  '%'],
            'pval'  => ['P',  'pval_min',  'pval_max',  '%'],
            'cuval' => ['Cu', 'cuval_min', 'cuval_max', '%'],
            'wval'  => ['W',  'wval_min',  'wval_max',  '%'],
            'mnval' => ['Mn', 'mnval_min', 'mnval_max', '%'],
            'alval' => ['Al', 'alval_min', 'alval_max', '%'],
            'nival' => ['Ni', 'nival_min', 'nival_max', '%'],
            'bval'  => ['B',  'bval_min',  'bval_max',  '%'],
            'sival' => ['Si', 'sival_min', 'sival_max', '%'],
            'crval' => ['Cr', 'crval_min', 'crval_max', '%'],
            'vval'  => ['V',  'vval_min',  'vval_max',  '%'],
            'znval' => ['Zn', 'znval_min', 'znval_max', '%'],
            'sval'  => ['S',  'sval_min',  'sval_max',  '%'],
            'moval' => ['Mo', 'moval_min', 'moval_max', '%'],
            'tival' => ['Ti', 'tival_min', 'tival_max', '%'],
            'feval' => ['Fe', 'feval_min', 'feval_max', '%'],

            // Mechanical Properties
            'ts' => ['T.S', 'ts_min', 'ts_max', ''],
            'ys' => ['Y.S', 'ys_min', 'ys_max', ''],
            'el' => ['EL', 'el_min', 'el_max', '%'],
            'hardness' => ['Hardness', 'hns_min', 'hns_max', ''],

            // Metallographic Characteristics
            'a_thick' => ['A Thick', 'a_thick', null, ''],
            'a_thin' => ['A Thin', 'a_thin', null, ''],
            'b_thick' => ['B Thick', 'b_thick', null, ''],
            'b_thin' => ['B Thin', 'b_thin', null, ''],
            'c_thick' => ['C Thick', 'c_thick', null, ''],
            'c_thin' => ['C Thin', 'c_thin', null, ''],
            'd_thick' => ['D Thick', 'd_thick', null, ''],
            'd_thin' => ['D Thin', 'd_thin', null, ''],
            'decarb' => ['Decarb', 'decarb', null, ''],
            'grain_size' => ['Grain Size', 'grain_size', null, ''],
            'micro_structure' => ['Micro Structure', 'micro_structure', null, ''],

            // Gas Content
            'h2' => ['H2', 'h2', null, ''],
            'o2' => ['O2', 'o2', null, ''],
            'n2' => ['N2', 'n2', null, ''],

            // Macro and Step Down
            'macro_test' => ['Macro', 'macro_test', null, ''],
            'step_down_test' => ['Step Down Test', 'step_down_test', null, ''],

            // Non Destructive Testing
            'spark_test' => ['Spark Test', 'spark_test', null, ''],
            'ultrasonic_test' => ['Ultrasonic Test', 'ultrasonic_test', null, ''],
            'anti_mixup_test' => ['Anti Mix Up Test', 'anti_mixup_test', null, ''],
            'color_code' => ['Color Code', 'color_code', null, ''],
        ];

        /*
        |--------------------------------------------------------------------------
        | Category Mapping
        |--------------------------------------------------------------------------
        */

        $categoryMap = [

            'cval' => 'Chemical Composition',
            'pval' => 'Chemical Composition',
            'cuval' => 'Chemical Composition',
            'wval' => 'Chemical Composition',
            'mnval' => 'Chemical Composition',
            'alval' => 'Chemical Composition',
            'nival' => 'Chemical Composition',
            'bval' => 'Chemical Composition',
            'sival' => 'Chemical Composition',
            'crval' => 'Chemical Composition',
            'vval' => 'Chemical Composition',
            'znval' => 'Chemical Composition',
            'sval' => 'Chemical Composition',
            'moval' => 'Chemical Composition',
            'tival' => 'Chemical Composition',
            'feval' => 'Chemical Composition',

            'ts' => 'Mechanical Properties',
            'ys' => 'Mechanical Properties',
            'el' => 'Mechanical Properties',
            'hardness' => 'Mechanical Properties',

            'a_thick' => 'Metallographic Characteristics',
            'a_thin' => 'Metallographic Characteristics',
            'b_thick' => 'Metallographic Characteristics',
            'b_thin' => 'Metallographic Characteristics',
            'c_thick' => 'Metallographic Characteristics',
            'c_thin' => 'Metallographic Characteristics',
            'd_thick' => 'Metallographic Characteristics',
            'd_thin' => 'Metallographic Characteristics',
            'decarb' => 'Metallographic Characteristics',
            'grain_size' => 'Metallographic Characteristics',
            'micro_structure' => 'Metallographic Characteristics',

            'h2' => 'Gas Content',
            'o2' => 'Gas Content',
            'n2' => 'Gas Content',

            'macro_test' => 'Macro and Step Down',
            'step_down_test' => 'Macro and Step Down',

            'spark_test' => 'Non Destructive Testing',
            'ultrasonic_test' => 'Non Destructive Testing',
            'anti_mixup_test' => 'Non Destructive Testing',
            'color_code' => 'Non Destructive Testing',
        ];

        foreach ($unloadWeights as $unloadWeight) {

            $vehicleId = $unloadWeight->vehicle_id;
            $customerId = $unloadWeight->cust_id;
            $poItemId = $unloadWeight->purchase_order_item_id;

            /*
            |--------------------------------------------------------------------------
            | Weight Record
            |--------------------------------------------------------------------------
            */

            $weighRecord = Weight::where('vehicle_id', $vehicleId)
                ->where('cust_id', $customerId)
                ->first();

            /*
            |--------------------------------------------------------------------------
            | Lab Test Receiving Record
            |--------------------------------------------------------------------------
            */

            $labTest = PurchaseOrderitemReceiving::where('vehical_id', $vehicleId)
                ->where('customer_id', $customerId)
                ->where('purchase_order_item_id', $poItemId)
                ->where('lab_test', '1')
                ->first();

            if (!$labTest) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Purchase Order Item
            |--------------------------------------------------------------------------
            */

            $item = PurchaseOrderItem::find($poItemId);

            if (!$item) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Work Order
            |--------------------------------------------------------------------------
            */

            $workorder = DB::table('work_orders_and_process')
                ->where('po_item_id', $poItemId)
                ->first();

            /*
            |--------------------------------------------------------------------------
            | Size
            |--------------------------------------------------------------------------
            */

            $sizeName = Size::where('id', $item->size_id)
                ->value('size_name');

            /*
            |--------------------------------------------------------------------------
            | NEW GRADE TABLE
            |--------------------------------------------------------------------------
            | Primary key is gid, not id.
            */

            $grade = DB::table('grade')->where('id', $item->grade_id)->first();

            $customerName = Customer::where('id', $item->cust_id)
                ->value('company_name');

            $productionId = $workorder->id ?? null;

            /*
            |--------------------------------------------------------------------------
            | Get Saved Lab Results
            |--------------------------------------------------------------------------
            */

            $savedResults = LabResult::where(
                'purchase_order_item_id',
                $item->id
            )->get();

            $propertyValues = [];

            foreach ($savedResults as $saved) {

                $actualValues = $saved->actual_value;

                if (is_string($actualValues)) {
                    $actualValues = json_decode($actualValues, true);
                }

                $actualValues = is_array($actualValues)
                    ? $actualValues
                    : [];

                foreach ($actualValues as $actual) {

                    if (!is_array($actual)) {
                        continue;
                    }

                    /*
                    * New format:
                    * [
                    *   'property_key' => 'cval',
                    *   'value' => 0.20
                    * ]
                    */

                    $propertyKey = $actual['property_key'] ?? null;

                    if ($propertyKey) {

                        $propertyValues[$propertyKey]['actual_value'] =
                            $actual['value'] ?? null;
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Prepare ALL Properties From NEW GRADE TABLE
            |--------------------------------------------------------------------------
            */

            $gradeProperties = [];

            foreach ($gradePropertyMap as $key => $mapping) {

                [$propertyName, $minColumn, $maxColumn, $unit] = $mapping;

                $minValue = ($grade && $minColumn)
                    ? ($grade->{$minColumn} ?? null)
                    : null;

                $maxValue = ($grade && $maxColumn)
                    ? ($grade->{$maxColumn} ?? null)
                    : null;

                if (!$maxColumn && $grade && $minColumn) {
                    $minValue = $grade->{$minColumn} ?? null;
                }

                $saved = $propertyValues[$key] ?? [];

                /*
                |--------------------------------------------------------------------------
                | Yes / No Properties
                |--------------------------------------------------------------------------
                */

                if ($unit === 'yes_no') {

                    $minValue = (string) $minValue === '1'
                        ? 'Yes'
                        : 'No';

                    $maxValue = null;
                }

                $gradeProperties[] = [

                    'category_name' => $categoryMap[$key] ?? 'Other',

                    'property_key' => $key,

                    'property_name' => $propertyName,

                    'unit' => $unit === 'yes_no' ? '' : $unit,

                    'min_value' => $minValue,

                    'max_value' => $maxValue,

                    'actual_value' => $saved['actual_value'] ?? null,

                ];
            }

            /*
            |--------------------------------------------------------------------------
            | Prepare Unloader Data
            |--------------------------------------------------------------------------
            */

            $unloaderData[] = [

                'unload_weight_id' => $unloadWeight->id,

                'vehicle_id' => $vehicleId,

                'weight_id' => $weighRecord?->id,

                'customer_id' => $item->cust_id,

                'cust_id' => $item->cust_id,

                'customer_name' => $customerName ?? '-',

                'purchase_order_item_id' => $item->id,

                'production_id' => $productionId,

                'po_item_qty' => $item->qty ?? 0,

                'received_qty' => $unloadWeight->received_qty ?? 0,

                'production_used_qty' => $workorder->material_send_for_work ?? null,

                'order_price' => $item->rate ?? 0,

                'received_price' => $unloadWeight->received_price ?? 0,

                'size_id' => $item->size_id,

                'size_name' => $sizeName ?? '-',

                'grade_id' => $item->grade_id,

                // New grade table column is grade, not grade_name.
                'grade_name' => $grade?->grade ?? '-',

                'grade_description' => $grade?->gradedesc ?? '-',

                'grade_type' => $grade?->gradetype ?? 0,

                'furnance_heat_no' => $labTest->furnance_heat_no,

                'genrated_heat_no' => $labTest->genrated_heat_no,

                'lab_test' => $labTest->lab_test,

                'item_remarks' => $item->remarks,

                'formlist' => $unloadWeight->formlist,

                'grade_reactions' => $gradeProperties,

                'created_at' => $unloadWeight->created_at,

                'updated_at' => $unloadWeight->updated_at,

            ];
        }
        //echo"<pre>";print_r($unloaderData);die;
        return view('lab.index', compact('unloaderData'));
    }

    /*public function store(Request $request)
    {
        echo"<pre>";print_r($request->all());die;
        $validated = $request->validate([
            'stage' => ['required', 'in:actual,final'],
            'formlist' => ['required'],
            'purchase_order_item_id' => [
                'required',
                'integer',
                'min:1',
                'exists:purchase_order_items,id'
            ],
            'values' => ['required', 'array', 'min:1'],
            'values.*.property_id' => ['required', 'integer', 'min:1'],
            'values.*.value' => ['required', 'numeric', 'min:0'],
        ]);

        try {

            DB::beginTransaction();

            if ($validated['stage'] == 'actual') {

                if ($validated['formlist'] != 'Material In') {
                    DB::rollBack();

                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid Formlist.'
                    ], 422);
                }

                // Get PO Receiving Record
                $receiving = DB::table('poitem_receiving')
                    ->where(
                        'purchase_order_item_id',
                        $validated['purchase_order_item_id']
                    )
                    ->first();

                if (!$receiving) {
                    DB::rollBack();

                    return response()->json([
                        'success' => false,
                        'message' => 'PO Receiving record not found.'
                    ], 404);
                }

                $propertyIds = [];
                $gradeCategoryIds = [];
                $actualValues = [];
                $minValues = [];
                $maxValues = [];

                foreach ($validated['values'] as $value) {

                    $propertyId = $value['property_id'];

                    // Get Grade Reactions According to Grade & Property
                    $reactions = DB::table('grade_reactions')
                        ->where('grade_id', $receiving->grade_id)
                        ->where('property_id', $propertyId)
                        ->get();

                    if ($reactions->isEmpty()) {

                        DB::rollBack();

                        return response()->json([
                            'success' => false,
                            'message' => "Grade reaction not found for property ID: {$propertyId}"
                        ], 422);
                    }

                    // Get Unique Grade Category IDs for Current Property
                    $currentGradeCategoryIds = $reactions
                        ->pluck('grade_category_id')
                        ->unique()
                        ->values()
                        ->toArray();

                    $propertyIds[] = $propertyId;

                    // Actual Values with Grade Category ID
                    $actualValues[] = [
                        'property_id' => $propertyId,
                        'grade_category_id' => $currentGradeCategoryIds,
                        'value' => $value['value']
                    ];

                    // Store Grade Category IDs
                    foreach ($reactions as $reaction) {

                        $gradeCategoryIds[] = $reaction->grade_category_id;

                        $minValues[] = [
                            'property_id' => $propertyId,
                            'min_value' => $reaction->min_value
                        ];

                        $maxValues[] = [
                            'property_id' => $propertyId,
                            'max_value' => $reaction->max_value
                        ];
                    }
                }

                // Remove Duplicate IDs
                $propertyIds = array_values(array_unique($propertyIds));

                $gradeCategoryIds = array_values(array_unique($gradeCategoryIds));

                // Insert Lab Results
                DB::table('lab_results')->insert([
                    'cust_id' => $receiving->customer_id,
                    'purchase_order_item_id' => $validated['purchase_order_item_id'],
                    'size_id' => $receiving->size_id,
                    'grade_id' => $receiving->grade_id,

                    'actual_value' => json_encode($actualValues),

                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            } else {

                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Final stage logic is not implemented yet.'
                ], 422);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Actual values saved successfully.'
            ]);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Something went wrong.',
                'error' => $e->getMessage()
            ], 500);
        }
    }*/


public function store(Request $request)
{
    $validated = $request->validate([
        'stage' => ['required', 'in:actual,final'],
        'formlist' => ['required'],
        'purchase_order_item_id' => [
            'required',
            'integer',
            'min:1',
            'exists:purchase_order_items,id'
        ],
        'values' => ['required', 'array', 'min:1'],

        'values.*.property_key' => ['required', 'string'],
        'values.*.property_name' => ['nullable', 'string'],
        'values.*.unit' => ['nullable', 'string'],
        'values.*.min_value' => ['nullable'],
        'values.*.max_value' => ['nullable'],
        'values.*.actual_value' => ['required', 'numeric', 'min:0'],
    ]);

    try {

        DB::beginTransaction();

        if ($validated['stage'] !== 'actual') {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Final stage logic is not implemented yet.'
            ], 422);
        }

        if ($validated['formlist'] != 'Material In') {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Invalid Formlist.'
            ], 422);
        }

        // Get PO Receiving Record
        $receiving = DB::table('poitem_receiving')
            ->where(
                'purchase_order_item_id',
                $validated['purchase_order_item_id']
            )
            ->first();

        if (!$receiving) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'PO Receiving record not found.'
            ], 404);
        }

        // Prepare actual values JSON
        $actualValues = [];

        foreach ($validated['values'] as $value) {

            $actualValues[] = [
                'property_key' => $value['property_key'],
                'property_name' => $value['property_name'] ?? '',
                'unit' => $value['unit'] ?? '',
                'min_value' => $value['min_value'] ?? '',
                'max_value' => $value['max_value'] ?? '',
                'actual_value' => $value['actual_value']
            ];

        }

        // Save Lab Results
        DB::table('lab_results')->insert([
            'cust_id' => $receiving->customer_id,
            'purchase_order_item_id' => $validated['purchase_order_item_id'],
            'size_id' => $receiving->size_id,
            'grade_id' => $receiving->grade_id,
            'actual_value' => json_encode($actualValues),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Actual values saved successfully.'
        ]);

    } catch (\Throwable $e) {

        DB::rollBack();

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong.',
            'error' => $e->getMessage()
        ], 500);
    }
}


}
