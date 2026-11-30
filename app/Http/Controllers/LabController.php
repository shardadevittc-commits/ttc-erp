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

        foreach ($unloadWeights as $unloadWeight) {

            $vehicleId = $unloadWeight->vehicle_id;
            $customerId = $unloadWeight->cust_id;
            $poItemId = $unloadWeight->purchase_order_item_id;

            $weighRecord = Weight::where('vehicle_id', $vehicleId)
                ->where('cust_id', $customerId)
                ->first();

            $labTest = PurchaseOrderitemReceiving::where('vehical_id', $vehicleId)
                ->where('customer_id', $customerId)
                ->where('purchase_order_item_id', $poItemId)
                ->where('lab_test', '1')
                ->first();

            if (!$labTest) {
                continue;
            }

            $item = PurchaseOrderItem::find($poItemId);

            if (!$item) {
                continue;
            }

            $workorderProcesses = WorkOrderProcess::where('po_item_id', $poItemId)
                ->orderBy('id')
                ->get();
            $workorder = $workorderProcesses->first();
            $totalReceivedQty = (float) PurchaseOrderitemReceiving::where(
                'purchase_order_item_id',
                $poItemId
            )->sum('received_qty');
            $totalProductionSentQty = (float) $workorderProcesses->sum(
                'material_send_for_work'
            );

            $sizeName = Size::where('id', $item->size_id)
                ->value('size_name');

            $grade = Grade::find($item->grade_id);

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

                $minValues = $saved->min_value;

                $maxValues = $saved->max_value;

                // Decode JSON if values are strings.
                if (is_string($actualValues)) {
                    $actualValues = json_decode($actualValues, true);
                }

                if (is_string($minValues)) {
                    $minValues = json_decode($minValues, true);
                }

                if (is_string($maxValues)) {
                    $maxValues = json_decode($maxValues, true);
                }

                $actualValues = is_array($actualValues) ? $actualValues : [];
                $minValues = is_array($minValues) ? $minValues : [];
                $maxValues = is_array($maxValues) ? $maxValues : [];


                // Actual Values.
                foreach ($actualValues as $actual) {

                    if (!isset($actual['property_id'])) {
                        continue;
                    }

                    $propertyId = $actual['property_id'];

                    $propertyValues[$propertyId]['actual_value'] =
                        $actual['value'] ?? null;
                }


                // Min Values.
                foreach ($minValues as $min) {

                    if (!isset($min['property_id'])) {
                        continue;
                    }

                    $propertyId = $min['property_id'];

                    $propertyValues[$propertyId]['min_value'] =
                        $min['min_value'] ?? null;
                }


                // Max Values.
                foreach ($maxValues as $max) {

                    if (!isset($max['property_id'])) {
                        continue;
                    }

                    $propertyId = $max['property_id'];

                    $propertyValues[$propertyId]['max_value'] =
                        $max['max_value'] ?? null;
                }
            }


            /*
            |--------------------------------------------------------------------------
            | Grade Reactions
            |--------------------------------------------------------------------------
            */

            $gradeReactions = GradeReaction::with([
                'property.gradeCategory',
                'category'
            ])
            ->where('grade_id', $item->grade_id)
            ->get();


            /*
            |--------------------------------------------------------------------------
            | Prepare Property Wise Data
            |--------------------------------------------------------------------------
            */

            $gradeProperties = $gradeReactions->map(
                function ($reaction) use ($propertyValues) {

                    $property = $reaction->property;

                    $propertyId = $reaction->property_id;

                    $saved = $propertyValues[$propertyId] ?? [];

                    return [

                        'category_id' => $reaction->grade_category_id
                            ?? $property?->category_id,

                        'category_name' => $reaction->category?->name
                            ?? $property?->gradeCategory?->name
                            ?? 'Other',

                        'property_id' => $propertyId,

                        'property_name' => $property?->name ?? '-',

                        'unit' => $property?->unit ?? '',

                        'min_value' => $saved['min_value']
                            ?? $reaction->min_value
                            ?? null,

                        'max_value' => $saved['max_value']
                            ?? $reaction->max_value
                            ?? null,

                        'actual_value' => $saved['actual_value'] ?? null,

                    ];

                }
            )->values()->all();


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

                'grade_name' => $grade?->grade_name ?? '-',

                'furnance_heat_no' => $labTest?->furnance_heat_no,

                'genrated_heat_no' => $labTest?->genrated_heat_no,

                'lab_test' => $labTest?->lab_test,

                'item_remarks' => $item->remarks,

                'formlist' => $unloadWeight->formlist,

                'grade_reactions' => $gradeProperties,

                'created_at' => $unloadWeight->created_at,

                'updated_at' => $unloadWeight->updated_at,

            ];
        }
        //pr($unloaderData);die;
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

    /*
    |--------------------------------------------------------------------------
    | Save Actual Values and Final Values
    |--------------------------------------------------------------------------
    */

    /*public function store(Request $request)
    {
        echo"<pre>";print_r($request->all());die;
        $validated = $request->validate([
            'stage' => ['required','in:actual,final'],
            'purchase_order_item_id' => ['required','integer','min:1','exists:purchase_order_items,id'],
            'values' => ['required','array','min:1'],
            'values.*.property_id' => ['required','integer','min:1'],
            'values.*.value' => ['required','numeric','min:0'],
        ]);

        DB::transaction(function () use ($validated) {

            $purchaseOrderItem = PurchaseOrderItem::where('id', $validated['purchase_order_item_id'])->lockForUpdate()->firstOrFail();

            if ($validated['stage'] === 'final') {

                $workOrderId = DB::table('work_orders_and_process')->where('po_item_id', $validated['purchase_order_item_id'])->first();

                if (!$workOrderId || empty($workOrderId->id)) {

                    throw ValidationException::withMessages([
                        'production_id' => 'Production ID not found.'
                    ]);
                }
            }

            $gradeProperties = GradeReaction::where('grade_id',$purchaseOrderItem->grade_id)->pluck('property_id')
                ->map(fn ($id) => (int) $id)->unique()->values()->all();

            if (empty($gradeProperties)) {
                throw ValidationException::withMessages([
                    'values' => 'No grade properties found.'
                ]);
            }
            $submittedIds = collect($validated['values'])->pluck('property_id')->map(fn ($id) => (int) $id);

            if ($submittedIds->unique()->count() !== $submittedIds->count()) {
                throw ValidationException::withMessages([
                    'values' => 'Duplicate properties are not allowed.'
                ]);
            }

            foreach ($submittedIds as $propertyId) {
                if (!in_array($propertyId, $gradeProperties, true)) {
                    throw ValidationException::withMessages([
                        'values' => 'Invalid property ID: ' . $propertyId
                    ]);
                }
            }

            $savedResults = LabResult::where('purchase_order_item_id',$purchaseOrderItem->id)
                ->lockForUpdate()->get()->keyBy('property_id');

            $assertCompleteSubmission = function ($expectedIds) use ($submittedIds) {
                $expectedIds = collect($expectedIds);
                $missingIds = $expectedIds->diff($submittedIds);
                $unexpectedIds = $submittedIds->diff($expectedIds);

                if ($missingIds->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'values' => 'Submit all unsaved property values.'
                    ]);
                }
                if ($unexpectedIds->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'values' => 'Only unsaved property values can be submitted.'
                    ]);
                }
            };

            if ($validated['stage'] === 'actual') {

                $pendingActualIds = collect($gradeProperties)
                    ->filter(function ($propertyId) use ($savedResults) {
                        $saved = $savedResults->get($propertyId);
                        return !$saved || $saved->actual_value === null || $saved->actual_value === '';
                    })
                    ->values();

                $assertCompleteSubmission($pendingActualIds);

                foreach ($validated['values'] as $row) {

                    $propertyId = (int) $row['property_id'];

                    $existing = $savedResults->get($propertyId);
                    if ($existing && $existing->actual_value !== null && $existing->actual_value !== '') {
                        throw ValidationException::withMessages([
                            'values' =>
                                'Actual value already saved for property ID: '
                                . $propertyId
                        ]);
                    }

                    $labResult = $existing ?: new LabResult();
                    $labResult->purchase_order_item_id = $purchaseOrderItem->id;
                    $labResult->property_id = $propertyId;
                    $labResult->actual_value = $row['value'];
                    $labResult->save();
                }
                return;
            }
            if ($validated['stage'] === 'final') {

                foreach ($gradeProperties as $propertyId) {

                    $saved = $savedResults->get($propertyId);

                    if (!$saved ||$saved->actual_value === null ||$saved->actual_value === '') {
                        throw ValidationException::withMessages([
                            'values' =>
                                'First save all Actual Values.'
                        ]);
                    }
                }

                $pendingFinalIds = collect($gradeProperties)
                    ->filter(function ($propertyId) use ($savedResults) {
                        $saved = $savedResults->get($propertyId);

                        return !$saved ||$saved->final_value === null ||$saved->final_value === '';
                    })->values();

                $assertCompleteSubmission($pendingFinalIds);

                foreach ($validated['values'] as $row) {

                    $propertyId = (int) $row['property_id'];
                    $labResult = $savedResults->get($propertyId);
                    if (!$labResult) {
                        throw ValidationException::withMessages([
                            'values' => 'Actual value not found.'
                        ]);
                    }
                    if ($labResult->final_value !== null && $labResult->final_value !== '') {
                        throw ValidationException::withMessages([
                            'values' =>
                                'Final value already saved for property ID: '
                                . $propertyId
                        ]);
                    }
                    $labResult->final_value = $row['value'];
                    $labResult->save();
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => $validated['stage'] === 'actual' ? 'Actual values saved successfully.' : 'Final values saved successfully.',
        ]);
    }*/

    /* public function store(Request $request)
    {
        $validated = $request->validate([
            'stage' => ['required', 'in:actual,final'],
            'formlist' => ['required'],
            'purchase_order_item_id' => ['required', 'integer', 'min:1', 'exists:purchase_order_items,id'],
            'values' => ['required', 'array', 'min:1'],
            'values.*.property_id' => ['required', 'integer', 'min:1'],
            'values.*.value' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            DB::beginTransaction();

            if ($validated['stage'] == 'actual') {

                if ($validated['formlist'] != 'Material In') {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'Invalid Formlist.'], 422);
                }

                $receiving = DB::table('poitem_receiving')->where('purchase_order_item_id', $validated['purchase_order_item_id'])->first();

                if (!$receiving) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'PO Receiving record not found.'], 404);
                }

                $propertyIds = [];
                $gradeCategoryIds = [];
                $actualValues = [];
                $minValues = [];
                $maxValues = [];

                foreach ($validated['values'] as $value) {

                    $propertyId = $value['property_id'];

                    $reactions = DB::table('grade_reactions')
                        ->where('grade_id', $receiving->grade_id)
                        ->where('property_id', $propertyId)
                        ->get();

                    if ($reactions->isEmpty()) {
                        DB::rollBack();
                        return response()->json(['success' => false, 'message' => "Grade reaction not found for property ID: {$propertyId}"], 422);
                    }

                    $propertyIds[] = $propertyId;

                    $actualValues[] = [
                        'property_id' => $propertyId,
                        'value' => $value['value']
                    ];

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

                $propertyIds = array_values(array_unique($propertyIds));
                $gradeCategoryIds = array_values(array_unique($gradeCategoryIds));

                DB::table('lab_results')->insert([
                    'cust_id' => $receiving->customer_id,
                    'purchase_order_item_id' => $validated['purchase_order_item_id'],
                    'size_id' => $receiving->size_id,
                    'grade_id' => $receiving->grade_id,
                    'grade_category_id' => json_encode($gradeCategoryIds),
                    'property_id' => json_encode($propertyIds),
                    'actual_value' => json_encode($actualValues),
                    'min_value' => json_encode($minValues),
                    'max_value' => json_encode($maxValues),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            } else {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Final stage logic is not implemented yet.'], 422);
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
    } */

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
 
                    'grade_category_id' => json_encode($gradeCategoryIds),
 
                    'property_id' => json_encode($propertyIds),
 
                    'actual_value' => json_encode($actualValues),
 
                    'min_value' => json_encode($minValues),
 
                    'max_value' => json_encode($maxValues),
 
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
    }

}
