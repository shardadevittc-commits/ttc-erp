<?php

namespace App\Http\Controllers;

use App\Models\Size;
use App\Models\Grade;
use App\Models\GradeReaction;
use App\Models\Customer;
use App\Models\Branch;
use App\Models\Weight;
use App\Models\PurchaseOrderItem;
use App\Models\UnloadWeight;
use App\Models\PurchaseOrderitemReceiving;
use App\Models\LabResult;
use App\Models\SaleOrderItem;
use App\Models\WorkOrderProcess;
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

            $initialLabResults = LabResult::where(
                'purchase_order_item_id',
                $item->id
            )
                ->whereNull('parent_id')
                ->get();

            $initialLab = $initialLabResults->sortByDesc('id')->first();
            $savedResults = $initialLabResults;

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

                'initial_lab_id' => $initialLab?->id,

                'production_id' => $productionId,

                'po_item_qty' => $item->qty ?? 0,

                'received_qty' => $unloadWeight->received_qty ?? 0,

                'total_received_qty' => $totalReceivedQty,

                'production_used_qty' => $workorder->material_send_for_work ?? null,

                'total_production_sent_qty' => $totalProductionSentQty,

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
    
    public function finishedLab(LabResult $labResult)
    {
        abort_unless($labResult->parent_id === null, 404);

        $purchaseOrderItem = PurchaseOrderItem::with([
            'customer',
            'grade',
            'size',
            'receivings',
        ])->findOrFail($labResult->purchase_order_item_id);

        $processes = WorkOrderProcess::with([
            'saleOrderItem.product',
            'finishedLabResults',
        ])
            ->where('po_item_id', $purchaseOrderItem->id)
            ->orderBy('id')
            ->get();

        $receivedQty = (float) $purchaseOrderItem->receivings->sum('received_qty');
        $finishedQty = (float) LabResult::where(
            'purchase_order_item_id',
            $purchaseOrderItem->id
        )
            ->whereNotNull('parent_id')
            ->sum('finished_material_weight');
        $initialLabComplete = $this->isInitialLabComplete($labResult);
        $remainingQty = max(0, $receivedQty - $finishedQty);

        foreach ($processes as $process) {
            $processQty = (float) $process->material_send_for_work;
            $eligible = $initialLabComplete
                && $process->status === 'completed'
                && $process->finishedLabResults->isEmpty()
                && $process->saleOrderItem !== null
                && (int) $process->grade_id === (int) $labResult->grade_id
                && $processQty > 0
                && round($processQty, 3) <= round($remainingQty, 3);

            $process->setAttribute('finished_lab_eligible', $eligible);
            $process->setAttribute(
                'material_unit',
                $this->saleOrderQuantityUnit($process->saleOrderItem)
            );
            if ($eligible) {
                $remainingQty -= $processQty;
            }
        }

        return view('lab.finishedLab.index', [
            'initialLab' => $labResult,
            'purchaseOrderItem' => $purchaseOrderItem,
            'properties' => $this->gradeProperties((int) $labResult->grade_id, $labResult),
            'processes' => $processes,
            'receivedQty' => $receivedQty,
            'finishedQty' => $finishedQty,
            'initialLabComplete' => $initialLabComplete,
            'receivedUnit' => $this->purchaseOrderQuantityUnit(
                $purchaseOrderItem,
                $processes->first()?->saleOrderItem
            ),
        ]);
    }

    public function createFinishedLab(LabResult $labResult, WorkOrderProcess $workOrderProcess) {
        abort_unless($labResult->parent_id === null, 404);
        abort_unless(
            (int) $workOrderProcess->po_item_id === (int) $labResult->purchase_order_item_id,
            404
        );

        if (!$this->isInitialLabComplete($labResult)) {
            return redirect()
                ->route('lab.finished.index', $labResult)
                ->with('error', 'Complete the Initial Lab before entering a Finished Lab.');
        }

        if ($workOrderProcess->status !== 'completed') {
            return redirect()
                ->route('lab.finished.index', $labResult)
                ->with('error', 'Finished Lab is available only after production is completed.');
        }

        if (
            (float) $workOrderProcess->material_send_for_work <= 0
            || (int) $workOrderProcess->grade_id !== (int) $labResult->grade_id
        ) {
            return redirect()
                ->route('lab.finished.index', $labResult)
                ->with('error', 'The production quantity and grade must match the Initial Lab.');
        }

        if ($workOrderProcess->finishedLabResults()->exists()) {
            return redirect()
                ->route('lab.finished.index', $labResult)
                ->with('error', 'This production process already has a Finished Lab.');
        }

        $receivedQty = (float) PurchaseOrderitemReceiving::where(
            'purchase_order_item_id',
            $labResult->purchase_order_item_id
        )->sum('received_qty');
        $finishedQty = (float) LabResult::where(
            'purchase_order_item_id',
            $labResult->purchase_order_item_id
        )
            ->whereNotNull('parent_id')
            ->sum('finished_material_weight');

        if (
            $receivedQty <= 0
            || round($finishedQty + (float) $workOrderProcess->material_send_for_work, 3)
                > round($receivedQty, 3)
        ) {
            return redirect()
                ->route('lab.finished.index', $labResult)
                ->with('error', 'Finished Lab quantities cannot exceed the total received material quantity.');
        }

        if (!$workOrderProcess->saleOrderItem) {
            return redirect()
                ->route('lab.finished.index', $labResult)
                ->with('error', 'The production process is not linked to a Sale Order Item.');
        }

        $workOrderProcess->loadMissing('saleOrderItem.product');
        $purchaseOrderItem = PurchaseOrderItem::with(['customer', 'grade', 'size'])
            ->findOrFail($labResult->purchase_order_item_id);

        return view('lab.finishedLab.create', [
            'initialLab' => $labResult,
            'purchaseOrderItem' => $purchaseOrderItem,
            'workOrderProcess' => $workOrderProcess,
            'properties' => $this->gradeProperties(
                (int) $labResult->grade_id,
                $labResult
            ),
            'receivedQty' => (float) PurchaseOrderitemReceiving::where(
                'purchase_order_item_id',
                $purchaseOrderItem->id
            )->sum('received_qty'),
            'receivedUnit' => $this->purchaseOrderQuantityUnit(
                $purchaseOrderItem,
                $workOrderProcess->saleOrderItem
            ),
            'materialUnit' => $this->saleOrderQuantityUnit(
                $workOrderProcess->saleOrderItem
            ),
        ]);
    }

    public function storeFinishedLab(
        Request $request,
        LabResult $labResult,
        WorkOrderProcess $workOrderProcess
    ) {
        $validated = $request->validate([
            'values' => ['required', 'array', 'min:1'],
            'values.*.property_id' => ['required', 'integer', 'min:1'],
            'values.*.final_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use (
            $validated,
            $labResult,
            $workOrderProcess
        ) {
            $purchaseOrderItem = PurchaseOrderItem::whereKey(
                $labResult->purchase_order_item_id
            )
                ->lockForUpdate()
                ->firstOrFail();

            $initialLab = LabResult::whereKey($labResult->id)
                ->lockForUpdate()
                ->firstOrFail();

            $process = WorkOrderProcess::whereKey($workOrderProcess->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $initialLab->parent_id !== null
                || (int) $initialLab->purchase_order_item_id !== (int) $purchaseOrderItem->id
                || (int) $process->po_item_id !== (int) $purchaseOrderItem->id
            ) {
                throw ValidationException::withMessages([
                    'workOrderProcess' => 'The Finished Lab does not match this Initial Lab and Purchase Order Item.',
                ]);
            }

            if ($process->status !== 'completed') {
                throw ValidationException::withMessages([
                    'workOrderProcess' => 'Production must be completed before entering a Finished Lab.',
                ]);
            }

            if (!$process->sale_order_item_id) {
                throw ValidationException::withMessages([
                    'workOrderProcess' => 'The production process is not linked to a Sale Order Item.',
                ]);
            }

            if (!$process->saleOrderItem()->exists()) {
                throw ValidationException::withMessages([
                    'workOrderProcess' => 'The production process references an unavailable Sale Order Item.',
                ]);
            }

            if (
                (int) $process->grade_id !== (int) $initialLab->grade_id
                || !$this->isInitialLabComplete($initialLab)
            ) {
                throw ValidationException::withMessages([
                    'values' => 'The related Initial Lab must be complete and match the production grade.',
                ]);
            }

            if (LabResult::where('workorder_id', $process->id)
                ->whereNotNull('parent_id')
                ->exists()) {
                throw ValidationException::withMessages([
                    'workOrderProcess' => 'This production process already has a Finished Lab.',
                ]);
            }

            $gradeReactions = GradeReaction::where('grade_id', $initialLab->grade_id)
                ->orderBy('id')
                ->get();
            $expectedPropertyIds = $gradeReactions
                ->pluck('property_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            if ($expectedPropertyIds->isEmpty()) {
                throw ValidationException::withMessages([
                    'values' => 'No lab test properties are configured for this grade.',
                ]);
            }

            $submittedPropertyIds = collect($validated['values'])
                ->pluck('property_id')
                ->map(fn ($id) => (int) $id);

            if ($submittedPropertyIds->unique()->count() !== $submittedPropertyIds->count()) {
                throw ValidationException::withMessages([
                    'values' => 'Duplicate lab test properties are not allowed.',
                ]);
            }

            if (
                $expectedPropertyIds->diff($submittedPropertyIds)->isNotEmpty()
                || $submittedPropertyIds->diff($expectedPropertyIds)->isNotEmpty()
            ) {
                throw ValidationException::withMessages([
                    'values' => 'Submit a value for every lab test property configured for this grade.',
                ]);
            }

            $missingFinalValues = collect($validated['values'])
                ->filter(fn ($row) => !array_key_exists('final_value', $row)
                    || $row['final_value'] === null
                    || $row['final_value'] === '')
                ->isNotEmpty();

            if ($missingFinalValues) {
                throw ValidationException::withMessages([
                    'values' => 'Enter a Final value for every lab test property.',
                ]);
            }

            $receivings = PurchaseOrderitemReceiving::where(
                'purchase_order_item_id',
                $purchaseOrderItem->id
            )
                ->lockForUpdate()
                ->get();
            $receivedQty = (float) $receivings->sum('received_qty');
            $alreadyFinishedQty = (float) LabResult::where(
                'purchase_order_item_id',
                $purchaseOrderItem->id
            )
                ->whereNotNull('parent_id')
                ->lockForUpdate()
                ->get()
                ->sum('finished_material_weight');
            $finishedWeight = (float) $process->material_send_for_work;

            if ($finishedWeight <= 0) {
                throw ValidationException::withMessages([
                    'workOrderProcess' => 'The production quantity must be greater than zero.',
                ]);
            }

            if (
                $receivedQty <= 0
                || round($alreadyFinishedQty + $finishedWeight, 3) > round($receivedQty, 3)
            ) {
                throw ValidationException::withMessages([
                    'workOrderProcess' => 'Finished Lab quantities cannot exceed the total received material quantity.',
                ]);
            }

            $valuesByProperty = collect($validated['values'])->keyBy(
                fn ($row) => (int) $row['property_id']
            );
            $reactionsByProperty = $gradeReactions->groupBy('property_id');
            $finalValues = [];

            foreach ($expectedPropertyIds as $propertyId) {
                $propertyReactions = $reactionsByProperty->get($propertyId, collect());
                $propertyCategoryIds = $propertyReactions
                    ->pluck('grade_category_id')
                    ->unique()
                    ->values()
                    ->all();

                $finalValues[] = [
                    'property_id' => $propertyId,
                    'grade_category_id' => $propertyCategoryIds,
                    'value' => $valuesByProperty->get($propertyId)['final_value'],
                ];
            }

            LabResult::create([
                'parent_id' => $initialLab->id,
                'cust_id' => $purchaseOrderItem->cust_id,
                'purchase_order_item_id' => $purchaseOrderItem->id,
                'size_id' => $initialLab->size_id,
                'grade_id' => $initialLab->grade_id,
                'grade_category_id' => $initialLab->grade_category_id,
                'property_id' => $initialLab->property_id,
                'actual_value' => $initialLab->actual_value,
                'min_value' => $initialLab->min_value,
                'max_value' => $initialLab->max_value,
                'final_value' => json_encode($finalValues),
                'workorder_id' => $process->id,
                'saleorder_item_id' => $process->sale_order_item_id,
                'finished_material_weight' => $finishedWeight,
                'created_by' => auth()->id(),
            ]);
        });

        return redirect()
            ->route('lab.finished.index', $labResult)
            ->with('success', 'Finished Lab values saved successfully.');
    }

    public function finalTc(LabResult $labResult, WorkOrderProcess $workOrderProcess)
    {
        return view(
            'lab.finishedLab.tc',
            $this->finalTcData($labResult, $workOrderProcess)
        );
    }

    private function finalTcData(LabResult $routeLabResult, WorkOrderProcess $routeWorkOrderProcess): array {
        $finishedLab = LabResult::query()
            ->with(['initialLab', 'createdBy'])
            ->whereKey($routeLabResult->id)
            ->whereNotNull('parent_id')
            ->firstOrFail();
        abort_unless($finishedLab->initialLab, 404);

        $workOrderProcess = WorkOrderProcess::with([
            'saleOrderItem.saleOrder.customer.country',
            'saleOrderItem.saleOrder.customer.state',
            'saleOrderItem.saleOrder.customer.city',
            'saleOrderItem.product',
            'saleOrderItem.size',
            'saleOrderItem.grade',
            'saleOrderItem.dispatchMaterials.gate.invoice',
            'purchaseOrder',
            'vehicle',
        ])->findOrFail($routeWorkOrderProcess->id);

        abort_unless(
            (int) $finishedLab->workorder_id === (int) $workOrderProcess->id
            && (int) $finishedLab->purchase_order_item_id === (int) $workOrderProcess->po_item_id
            && (int) $finishedLab->parent_id > 0
            && $workOrderProcess->status === 'completed',
            404
        );

        $saleOrderItem = $workOrderProcess->saleOrderItem;
        abort_unless(
            $saleOrderItem
            && (int) $finishedLab->saleorder_item_id === (int) $saleOrderItem->id,
            404
        );

        $saleOrder = $saleOrderItem->saleOrder;
        $customer = $saleOrder?->customer;
        $branch = Branch::latest()->first();
        $dispatch = $saleOrderItem->dispatchMaterials
            ->sortByDesc('id')
            ->first(fn ($material) => $material->gate?->invoice !== null);
        $invoice = $dispatch?->gate?->invoice;

        $actualValues = $this->actualValuesByProperty($finishedLab->initialLab);
        $finalValues = $this->valuesByProperty($finishedLab->final_value, 'value');
        $minimumValues = $this->valuesByProperty(
            $finishedLab->min_value,
            'min_value'
        );
        $maximumValues = $this->valuesByProperty(
            $finishedLab->max_value,
            'max_value'
        );
        $properties = GradeReaction::with([
            'property.gradeCategory',
            'category',
        ])
            ->where('grade_id', $finishedLab->grade_id)
            ->orderBy('id')
            ->get()
            ->unique('property_id')
            ->map(function ($reaction) use (
                $actualValues,
                $finalValues,
                $minimumValues,
                $maximumValues
            ) {
                $propertyId = (int) $reaction->property_id;
                $property = $reaction->property;

                return [
                    'property_id' => $propertyId,
                    'name' => $property?->name ?? 'Property ' . $propertyId,
                    'unit' => $property?->unit ?? '',
                    'category' => $reaction->category?->name
                        ?? $property?->gradeCategory?->name
                        ?? 'Other',
                    'minimum' => $minimumValues[$propertyId]
                        ?? $reaction->min_value,
                    'maximum' => $maximumValues[$propertyId]
                        ?? $reaction->max_value,
                    'actual' => $actualValues[$propertyId] ?? null,
                    'final' => $finalValues[$propertyId] ?? null,
                ];
            })
            ->values();

        $categoryHas = static fn (array $keywords) => static function ($property) use ($keywords) {
            $category = strtolower((string) $property['category']);
            $name = strtolower((string) $property['name']);

            foreach ($keywords as $keyword) {
                if (str_contains($category, $keyword) || str_contains($name, $keyword)) {
                    return true;
                }
            }

            return false;
        };

        $isMechanical = $categoryHas([
            'mechanical',
            'tensile',
            'elongation',
            'hardness',
            'impact',
            'strength',
        ]);
        $isMetallographic = $categoryHas([
            'metallographic',
            'microstructure',
            'grain',
            'decarb',
        ]);
        $isNdt = $categoryHas([
            'non destructive',
            'nondestructive',
            'ndt',
            'macro',
            'ultrasonic',
            'spark test',
        ]);
        $isGas = $categoryHas(['gas', 'hydrogen', 'oxygen', 'nitrogen']);
        $isHardness = $categoryHas(['hardness', 'bhn', 'hrc']);

        $chemicalProperties = $properties->reject(
            fn ($property) => $isMechanical($property)
                || $isMetallographic($property)
                || $isNdt($property)
                || $isGas($property)
        );
        $mechanicalProperties = $properties->filter($isMechanical);
        $metallographicProperties = $properties->filter($isMetallographic);
        $ndtProperties = $properties->filter($isNdt);
        $gasProperties = $properties->filter($isGas);
        $hardnessProperties = $properties->filter($isHardness);

        $customerAddress = collect([
            $customer?->address,
            $customer?->city?->name,
            $customer?->state?->name,
            $customer?->country?->name,
            $customer?->pincode,
        ])->filter()->implode(', ');

        return [
            'finishedLab' => $finishedLab,
            'workOrderProcess' => $workOrderProcess,
            'saleOrderItem' => $saleOrderItem,
            'saleOrder' => $saleOrder,
            'customer' => $customer,
            'branch' => $branch,
            'invoice' => $invoice,
            'dispatch' => $dispatch,
            'properties' => $properties,
            'chemicalProperties' => $chemicalProperties,
            'mechanicalProperties' => $mechanicalProperties,
            'metallographicProperties' => $metallographicProperties,
            'ndtProperties' => $ndtProperties,
            'gasProperties' => $gasProperties,
            'hardnessProperties' => $hardnessProperties,
            'customerAddress' => $customerAddress,
            'branchLogoUrl' => $branch?->logo
                ? asset('storage/' . $branch->logo)
                : null,
            'quantityUnit' => $this->saleOrderQuantityUnit($saleOrderItem),
            'certificateNumber' => sprintf(
                'TC/WO-%d/LAB-%d',
                $workOrderProcess->id,
                $finishedLab->id
            ),
            'staticCertificateValues' => [
                'manufacturing_route' => 'As per approved manufacturing process',
                'tdc_number' => 'N/A',
                'supply_conditions' => 'As per purchase order',
                'prepared_by' => $finishedLab->createdBy?->name ?: 'Quality Control',
                'checked_by' => 'Quality Assurance',
                'approved_by' => 'Authorized Signatory',
                'spark_test' => '0',
                'ultrasonic_test' => '0',
                'anti_mix_up_test' => '0',
                'microstructure' => 'As specified',
                'hardness' => $hardnessProperties->first()['final'] ?? 'BHN',
            ],
        ];
    }

    private function gradeProperties(int $gradeId, LabResult $labResult): array
    {
        $actualValues = $this->actualValuesByProperty($labResult);
        $minValues = $this->valuesByProperty($labResult->min_value, 'min_value');
        $maxValues = $this->valuesByProperty($labResult->max_value, 'max_value');

        return GradeReaction::with(['property.gradeCategory', 'category'])
            ->where('grade_id', $gradeId)
            ->orderBy('id')
            ->get()
            ->map(function ($reaction) use ($actualValues, $minValues, $maxValues) {
                $property = $reaction->property;
                $propertyId = (int) $reaction->property_id;

                return [
                    'category_id' => $reaction->grade_category_id
                        ?? $property?->category_id,
                    'category_name' => $reaction->category?->name
                        ?? $property?->gradeCategory?->name
                        ?? 'Other',
                    'property_id' => $propertyId,
                    'property_name' => $property?->name ?? '-',
                    'unit' => $property?->unit ?? '',
                    'min_value' => $minValues[$propertyId] ?? $reaction->min_value,
                    'max_value' => $maxValues[$propertyId] ?? $reaction->max_value,
                    'actual_value' => $actualValues[$propertyId] ?? null,
                ];
            })
            ->values()
            ->all();
    }

    private function actualValuesByProperty(LabResult $labResult): array
    {
        return $this->valuesByProperty($labResult->actual_value, 'value');
    }

    private function valuesByProperty($rawValues, string $valueKey): array
    {
        if (is_string($rawValues)) {
            $rawValues = json_decode($rawValues, true);
        }

        if (!is_array($rawValues)) {
            return [];
        }

        $valuesByProperty = [];
        foreach ($rawValues as $row) {
            if (isset($row['property_id'])) {
                $valuesByProperty[(int) $row['property_id']] =
                    $row[$valueKey] ?? null;
            }
        }

        return $valuesByProperty;
    }

    private function isInitialLabComplete(LabResult $labResult): bool
    {
        $propertyIds = GradeReaction::where('grade_id', $labResult->grade_id)
            ->pluck('property_id')
            ->map(fn ($id) => (int) $id)
            ->unique();
        $actualValues = $this->actualValuesByProperty($labResult);

        return $propertyIds->isNotEmpty()
            && $propertyIds->every(
                fn ($propertyId) => array_key_exists($propertyId, $actualValues)
                    && $actualValues[$propertyId] !== null
                    && $actualValues[$propertyId] !== ''
            );
    }

    private function saleOrderQuantityUnit(?SaleOrderItem $saleOrderItem): string
    {
        return $saleOrderItem?->qty_type === SaleOrderItem::QTY_KGS
            ? 'KG'
            : 'Ton';
    }

    private function purchaseOrderQuantityUnit(
        PurchaseOrderItem $purchaseOrderItem,
        ?SaleOrderItem $saleOrderItem
    ): string {
        $unit = strtoupper(trim((string) $purchaseOrderItem->qty_unit));

        if (in_array($unit, ['KG', 'KGS', 'KILOGRAM', 'KILOGRAMS'], true)) {
            return 'KG';
        }

        if (in_array($unit, ['TON', 'TONS', 'MT', 'MTS'], true)) {
            return 'Ton';
        }

        return $purchaseOrderItem->qty_unit ?: $this->saleOrderQuantityUnit($saleOrderItem);
    }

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
