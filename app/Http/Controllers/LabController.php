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

    public function index(Request $request)
    {
        $unloadWeights = UnloadWeight::all();

        $unloaderData = [];

        $gradePropertyMap = $this->gradePropertyDefinitions();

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
            | Grade table fields
            |--------------------------------------------------------------------------
            */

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

            $initialLab = $initialLabResults->sortBy('id')->first();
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

                    $propertyKey = $actual['property_key'] ?? null;

                    if ($propertyKey) {

                        $propertyValues[$propertyKey]['actual_value'] =
                            $actual['actual_value'] ?? $actual['value'] ?? null;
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

                $propertyName = $mapping['name'];
                $minColumn = $mapping['min'];
                $maxColumn = $mapping['max'];
                $unit = $mapping['unit'];

                $minValue = ($grade && $minColumn)
                    ? ($grade->{$minColumn} ?? null)
                    : null;

                $maxValue = ($grade && $maxColumn)
                    ? ($grade->{$maxColumn} ?? null)
                    : null;

                if ($grade && $minValue === null && !empty($mapping['fallback'])) {
                    $minValue = $grade->{$mapping['fallback']} ?? null;
                }

                $saved = $propertyValues[$key] ?? [];

                /*
                |--------------------------------------------------------------------------
                | Yes / No Properties
                |--------------------------------------------------------------------------
                */

                if ($unit === 'yes_no' && $minValue !== null) {

                    $minValue = (string) $minValue === '1'
                        ? 'Yes'
                        : 'No';

                    $maxValue = null;
                }

                $gradeProperties[] = [

                    'category_name' => $mapping['category'],

                    'property_key' => $key,

                    'property_name' => $propertyName,

                    'unit' => $unit === 'yes_no' ? '' : $unit,

                    'min_value' => $minValue,

                    'max_value' => $maxValue,

                    'actual_value' => $saved['actual_value'] ?? null,

                ];
            }

            $actualSubmitted = collect($propertyValues)->contains(function ($property) {
                $actualValue = $property['actual_value'] ?? null;

                return $actualValue !== null && trim((string) $actualValue) !== '';
            });

            $finishedLabAvailable = false;

            if ($initialLab) {
                $finishedLabData = $this->finishedLabProcessData(
                    $item,
                    $initialLab,
                    $actualSubmitted
                );
                $finishedLabAvailable = $finishedLabData['eligible']
                    || $finishedLabData['has_finished_labs'];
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

                'finished_lab_available' => $finishedLabAvailable,

                'po_item_qty' => $item->qty ?? 0,

                'received_qty' => $unloadWeight->received_qty ?? 0,

                'total_received_qty' => $totalReceivedQty ?? 0,

                'production_used_qty' => $workorder->material_send_for_work ?? null,

                // 'total_production_sent_qty' => $totalProductionSentQty,

                'order_price' => $item->rate ?? 0,

                'received_price' => $unloadWeight->received_price ?? 0,

                'size_id' => $item->size_id,

                'size_name' => $sizeName ?? '-',

                'grade_id' => $item->grade_id,

                // New grade table column is grade, not grade_name.
                'grade_name' => $grade?->grade_name ?? '-',

                'grade_description' => $grade?->gradedesc ?? '-',

                'grade_type' => $grade?->gradetype ?? 0,

                'furnance_heat_no' => $labTest->furnance_heat_no,

                'genrated_heat_no' => $labTest->genrated_heat_no,

                'lab_test' => $labTest->lab_test,

                'item_remarks' => $item->remarks,

                'formlist' => $unloadWeight->formlist,

                'grade_reactions' => $gradeProperties,

                'actual_submitted' => $actualSubmitted,

                'created_at' => $unloadWeight->created_at,

                'updated_at' => $unloadWeight->updated_at,

            ];
        }
        //echo"<pre>";print_r($unloaderData);die;
        return view('lab.index', compact('unloaderData'));
    }

    public function finishedLab(LabResult $labResult)
    {
        $labResult = $this->originalInitialLab($labResult);

        $purchaseOrderItem = PurchaseOrderItem::with([
            'customer',
            'grade',
            'size',
        ])->findOrFail($labResult->purchase_order_item_id);
        abort_unless(
            (int) $labResult->grade_id === (int) $purchaseOrderItem->grade_id
            && Grade::find($labResult->grade_id),
            404
        );

        $initialLabComplete = $this->isInitialLabComplete($labResult);
        $finishedLabData = $this->finishedLabProcessData(
            $purchaseOrderItem,
            $labResult,
            $initialLabComplete
        );
        $processes = $finishedLabData['processes'];
        $receivedQty = $finishedLabData['received_qty'];
        $finishedQty = $finishedLabData['finished_qty'];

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
        $labResult = $this->originalInitialLab($labResult);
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
        abort_unless(
            (int) $labResult->grade_id === (int) $purchaseOrderItem->grade_id
            && Grade::find($labResult->grade_id),
            404
        );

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
            'values.*.property_key' => ['required', 'string', 'distinct'],
            'values.*.final_value' => ['nullable', 'string', 'max:255'],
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

            $routeLabResult = LabResult::whereKey($labResult->id)
                ->lockForUpdate()
                ->firstOrFail();

            $initialLab = LabResult::query()
                ->where('purchase_order_item_id', $purchaseOrderItem->id)
                ->whereNull('parent_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->firstOrFail();

            $process = WorkOrderProcess::whereKey($workOrderProcess->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $routeLabResult->parent_id !== null
                || (int) $routeLabResult->purchase_order_item_id !== (int) $purchaseOrderItem->id
                || $initialLab->parent_id !== null
                || (int) $initialLab->purchase_order_item_id !== (int) $purchaseOrderItem->id
                || (int) $initialLab->grade_id !== (int) $purchaseOrderItem->grade_id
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
                || (int) $process->grade_id !== (int) $purchaseOrderItem->grade_id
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

            $grade = Grade::find($initialLab->grade_id);
            $definitions = $this->gradePropertyDefinitions();
            $expectedPropertyKeys = collect(array_keys($definitions));

            if (!$grade || $expectedPropertyKeys->isEmpty()) {
                throw ValidationException::withMessages([
                    'values' => 'No lab test properties are configured for the selected grade.',
                ]);
            }

            $submittedValues = collect($validated['values'])->keyBy('property_key');
            $submittedPropertyKeys = $submittedValues->keys();

            if ($submittedPropertyKeys->diff($expectedPropertyKeys)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'values' => 'A submitted lab test field is not configured for this grade.',
                ]);
            }

            $this->validateGradeValues($validated['values'], $definitions, 'final_value');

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

            $finalValues = [];

            foreach ($definitions as $propertyKey => $definition) {
                $submittedValue = $submittedValues->get($propertyKey, []);

                $finalValues[] = [
                    'property_key' => $propertyKey,
                    'property_name' => $definition['name'],
                    'unit' => $definition['unit'] === 'yes_no' ? '' : $definition['unit'],
                    'value' => trim((string) ($submittedValue['final_value'] ?? '')),
                ];
            }

            LabResult::create([
                'parent_id' => $initialLab->id,
                'cust_id' => $purchaseOrderItem->cust_id,
                'purchase_order_item_id' => $purchaseOrderItem->id,
                'size_id' => $initialLab->size_id,
                'grade_id' => $initialLab->grade_id,
                /* 'grade_category_id' => $initialLab->grade_category_id,
                'property_id' => $initialLab->property_id, */
                'actual_value' => $initialLab->actual_value,
               /*  'min_value' => $initialLab->min_value,
                'max_value' => $initialLab->max_value, */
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
            && (int) $finishedLab->grade_id === (int) $workOrderProcess->grade_id
            && (int) $finishedLab->grade_id === (int) $finishedLab->initialLab->grade_id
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

        $grade = Grade::find($finishedLab->grade_id);
        abort_unless($grade, 404);
        abort_unless((int) $saleOrderItem->grade_id === (int) $grade->getKey(), 404);

        $properties = collect($this->gradeProperties(
            (int) $grade->getKey(),
            $finishedLab->initialLab,
            $finishedLab
        ))->map(function ($property) {
            return [
                'property_key' => $property['property_key'],
                'name' => $property['property_name'],
                'unit' => $property['unit'],
                'category' => $property['category_name'],
                'minimum' => $property['min_value'],
                'maximum' => $property['max_value'],
                'grade_value' => $property['grade_value'],
                'actual' => $property['actual_value'],
                'final' => $property['final_value'],
            ];
        });

        $chemicalProperties = $properties->where('category', 'Chemical Composition')->values();
        $mechanicalProperties = $properties->where('category', 'Mechanical Properties')->values();
        $metallographicProperties = $properties
            ->where('category', 'Metallographic Characteristics')
            ->concat($properties->where('property_key', 'step_down_test'))
            ->values();
        $ndtProperties = $properties
            ->where('category', 'Non Destructive Testing')
            ->concat($properties->where('property_key', 'macro_test'))
            ->values();
        $gasProperties = $properties->where('category', 'Gas Content')->values();
        $hardnessProperties = $properties->where('property_key', 'hardness')->values();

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
            'grade' => $grade,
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
                'hardness' => $hardnessProperties->first()['final'] ?? '-',
            ],
        ];
    }

    private function gradePropertyDefinitions(): array
    {
        $definitions = [];
        $chemicalProperties = [
            'cval' => ['C', '%'],
            'pval' => ['P', '%'],
            'cuval' => ['Cu', '%'],
            'wval' => ['W', '%'],
            'mnval' => ['Mn', '%'],
            'alval' => ['Al', '%'],
            'nival' => ['Ni', '%'],
            'bval' => ['B', '%'],
            'sival' => ['Si', '%'],
            'crval' => ['Cr', '%'],
            'vval' => ['V', '%'],
            'znval' => ['Zn', '%'],
            'sval' => ['S', '%'],
            'moval' => ['Mo', '%'],
            'tival' => ['Ti', '%'],
            'feval' => ['Fe', '%'],
        ];

        foreach ($chemicalProperties as $key => [$name, $unit]) {
            $definitions[$key] = [
                'name' => $name,
                'min' => $key . '_min',
                'max' => $key . '_max',
                'unit' => $unit,
                'category' => 'Chemical Composition',
                'numeric' => true,
            ];
        }

        foreach ([
            'ts' => ['T.S', 'ts_min', 'ts_max', 'ts', ''],
            'ys' => ['Y.S', 'ys_min', 'ys_max', 'ys', ''],
            'el' => ['EL', 'el_min', 'el_max', 'el', '%'],
            'hardness' => ['Hardness', 'hns_min', 'hns_max', 'hardness', ''],
        ] as $key => [$name, $min, $max, $fallback, $unit]) {
            $definitions[$key] = [
                'name' => $name,
                'min' => $min,
                'max' => $max,
                'fallback' => $fallback,
                'unit' => $unit,
                'category' => 'Mechanical Properties',
                'numeric' => true,
            ];
        }

        foreach ([
            'a_thick' => 'A Thick',
            'a_thin' => 'A Thin',
            'b_thick' => 'B Thick',
            'b_thin' => 'B Thin',
            'c_thick' => 'C Thick',
            'c_thin' => 'C Thin',
            'd_thick' => 'D Thick',
            'd_thin' => 'D Thin',
            'decarb' => 'Decarb',
            'grain_size' => 'Grain Size',
            'micro_structure' => 'Micro Structure',
        ] as $key => $name) {
            $definitions[$key] = [
                'name' => $name,
                'min' => $key,
                'max' => null,
                'unit' => '',
                'category' => 'Metallographic Characteristics',
                'numeric' => false,
            ];
        }

        foreach (['h2' => 'H2', 'o2' => 'O2', 'n2' => 'N2'] as $key => $name) {
            $definitions[$key] = [
                'name' => $name,
                'min' => $key,
                'max' => null,
                'unit' => '',
                'category' => 'Gas Content',
                'numeric' => true,
            ];
        }

        foreach ([
            'macro_test' => ['Macro', 'Macro and Step Down'],
            'step_down_test' => ['Step Down Test', 'Macro and Step Down'],
            'spark_test' => ['Spark Test', 'Non Destructive Testing'],
            'ultrasonic_test' => ['Ultrasonic Test', 'Non Destructive Testing'],
            'anti_mixup_test' => ['Anti Mix Up Test', 'Non Destructive Testing'],
            'color_code' => ['Color Code', 'Non Destructive Testing'],
        ] as $key => [$name, $category]) {
            $definitions[$key] = [
                'name' => $name,
                'min' => $key,
                'max' => null,
                'unit' => in_array($key, ['spark_test', 'ultrasonic_test', 'anti_mixup_test'], true)
                    ? 'yes_no'
                    : '',
                'category' => $category,
                'numeric' => false,
            ];
        }

        return $definitions;
    }

    private function gradeProperties(int $gradeId, LabResult $initialLab, ?LabResult $finishedLab = null): array
    {
        $grade = Grade::find($gradeId);

        if (!$grade) {
            return [];
        }

        $actualValues = $this->initialLabActualValues($initialLab);
        $finalValues = $finishedLab
            ? $this->valuesByKey($finishedLab->final_value, ['value', 'final_value'])
            : [];
        $definitions = $this->gradePropertyDefinitions();

        return collect($definitions)
            ->map(function (array $definition, string $key) use (
                $grade,
                $actualValues,
                $finalValues
            ) {
                $minimum = $grade->{$definition['min']} ?? null;
                $maximum = $definition['max']
                    ? ($grade->{$definition['max']} ?? null)
                    : null;

                if ($minimum === null && !empty($definition['fallback'])) {
                    $minimum = $grade->{$definition['fallback']} ?? null;
                }

                if ($definition['unit'] === 'yes_no' && $minimum !== null) {
                    $minimum = (string) $minimum === '1' ? 'Yes' : 'No';
                }

                return [
                    'category_name' => $definition['category'],
                    'property_key' => $key,
                    'property_name' => $definition['name'],
                    'unit' => $definition['unit'] === 'yes_no' ? '' : $definition['unit'],
                    'numeric' => $definition['numeric'],
                    'grade_value' => !empty($definition['fallback'])
                        ? ($grade->{$definition['fallback']} ?? null)
                        : null,
                    'min_value' => $minimum,
                    'max_value' => $maximum,
                    'actual_value' => $actualValues[$key] ?? null,
                    'final_value' => $finalValues[$key] ?? null,
                ];
            })
            ->values()
            ->all();
    }

    private function valuesByKey($rawValues, array $valueKeys): array
    {
        if (is_string($rawValues)) {
            $rawValues = json_decode($rawValues, true);
        }

        if (!is_array($rawValues)) {
            return [];
        }

        $valuesByKey = [];
        foreach ($rawValues as $row) {
            if (!is_array($row) || empty($row['property_key'])) {
                continue;
            }

            foreach ($valueKeys as $valueKey) {
                if (array_key_exists($valueKey, $row)) {
                    $valuesByKey[$row['property_key']] = $row[$valueKey];
                    break;
                }
            }
        }

        return $valuesByKey;
    }

    private function initialLabActualValues(LabResult $initialLab): array
    {
        $actualValues = [];

        $labResults = LabResult::query()
            ->where('purchase_order_item_id', $initialLab->purchase_order_item_id)
            ->whereNull('parent_id')
            ->orderBy('id')
            ->get(['actual_value']);

        foreach ($labResults as $labResult) {
            $actualValues = array_merge(
                $actualValues,
                $this->valuesByKey($labResult->actual_value, ['actual_value', 'value'])
            );
        }

        return $actualValues;
    }

    private function validateGradeValues(
        array $values,
        array $definitions,
        string $valueField
    ): void {
        $submittedKeys = collect($values)->pluck('property_key');
        $expectedKeys = collect(array_keys($definitions));

        if (
            $submittedKeys->unique()->count() !== $submittedKeys->count()
            || $submittedKeys->diff($expectedKeys)->isNotEmpty()
        ) {
            throw ValidationException::withMessages([
                'values' => 'Submit each configured lab test field no more than once.',
            ]);
        }

        foreach ($values as $index => $row) {
            $propertyKey = $row['property_key'];
            $value = trim((string) ($row[$valueField] ?? ''));
            $definition = $definitions[$propertyKey];

            if ($value === '') {
                continue;
            }

            if (
                $definition['numeric']
                && (!is_numeric($value) || (float) $value < 0)
            ) {
                throw ValidationException::withMessages([
                    "values.{$index}.{$valueField}" => $definition['name']
                        . ' must be a non-negative number.',
                ]);
            }

            if (
                $definition['unit'] === 'yes_no'
                && !in_array(strtolower($value), ['yes', 'no', '1', '0'], true)
            ) {
                throw ValidationException::withMessages([
                    "values.{$index}.{$valueField}" => $definition['name']
                        . ' must be Yes or No.',
                ]);
            }

            if (
                $propertyKey === 'color_code'
                && preg_match('/^#[0-9a-fA-F]{6}$/D', $value) !== 1
            ) {
                throw ValidationException::withMessages([
                    "values.{$index}.{$valueField}" => 'Select a valid color.',
                ]);
            }
        }
    }

    private function isInitialLabComplete(LabResult $labResult): bool
    {
        $actualValues = $this->initialLabActualValues($labResult);

        foreach ($actualValues as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                return true;
            }
        }

        return false;
    }

    private function originalInitialLab(LabResult $labResult): LabResult
    {
        abort_unless($labResult->parent_id === null, 404);

        return LabResult::query()
            ->where('purchase_order_item_id', $labResult->purchase_order_item_id)
            ->whereNull('parent_id')
            ->orderBy('id')
            ->firstOrFail();
    }

    private function finishedLabProcessData(
        PurchaseOrderItem $purchaseOrderItem,
        LabResult $initialLab,
        bool $initialLabComplete
    ): array {
        $processes = WorkOrderProcess::with([
            'saleOrderItem.product',
            'finishedLabResults',
        ])
            ->where('po_item_id', $purchaseOrderItem->id)
            ->orderBy('id')
            ->get();

        $finishedLabsQuery = LabResult::query()
            ->where('purchase_order_item_id', $purchaseOrderItem->id)
            ->whereNotNull('parent_id');
        $receivedQty = (float) PurchaseOrderitemReceiving::where(
            'purchase_order_item_id',
            $purchaseOrderItem->id
        )->sum('received_qty');
        $finishedQty = (float) (clone $finishedLabsQuery)->sum('finished_material_weight');
        $hasFinishedLabs = (clone $finishedLabsQuery)->exists();
        $remainingQty = max(0, $receivedQty - $finishedQty);

        foreach ($processes as $process) {
            $processQty = (float) $process->material_send_for_work;
            $eligible = $initialLabComplete
                && $process->status === 'completed'
                && $process->finishedLabResults->isEmpty()
                && $process->saleOrderItem !== null
                && (int) $process->grade_id === (int) $initialLab->grade_id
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

        return [
            'processes' => $processes,
            'received_qty' => $receivedQty,
            'finished_qty' => $finishedQty,
            'eligible' => $processes->contains(
                fn (WorkOrderProcess $process) => $process->finished_lab_eligible
            ),
            'has_finished_labs' => $hasFinishedLabs,
        ];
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

            'values.*.property_key' => ['required', 'string', 'distinct'],
            'values.*.actual_value' => ['nullable', 'string', 'max:255'],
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

            $purchaseOrderItem = PurchaseOrderItem::whereKey(
                $validated['purchase_order_item_id']
            )
                ->lockForUpdate()
                ->firstOrFail();

            if ($this->hasSubmittedActualValues((int) $purchaseOrderItem->id)) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Actual values have already been submitted for this purchase order item.',
                    'actual_submitted' => true,
                ], 409);
            }

            $grade = Grade::find($purchaseOrderItem->grade_id);
            if (!$grade) {
                throw ValidationException::withMessages([
                    'purchase_order_item_id' => 'The selected Purchase Order Item has no valid Grade.',
                ]);
            }

            $definitions = $this->gradePropertyDefinitions();
            $this->validateGradeValues(
                $validated['values'],
                $definitions,
                'actual_value'
            );

            $hasActualValue = collect($validated['values'])->contains(function ($value) {
                return trim((string) ($value['actual_value'] ?? '')) !== '';
            });

            if (!$hasActualValue) {
                throw ValidationException::withMessages([
                    'values' => 'Enter at least one actual value before saving.',
                ]);
            }

            $valuesByKey = collect($validated['values'])->keyBy('property_key');

            $actualValues = [];
            foreach ($definitions as $propertyKey => $definition) {
                if (!$valuesByKey->has($propertyKey)) {
                    continue;
                }

                $actualValue = trim((string) (
                    $valuesByKey->get($propertyKey)['actual_value'] ?? ''
                ));

                if ($actualValue === '') {
                    continue;
                }

                $minimum = $grade->{$definition['min']} ?? null;
                if ($minimum === null && !empty($definition['fallback'])) {
                    $minimum = $grade->{$definition['fallback']} ?? null;
                }
                if ($definition['unit'] === 'yes_no' && $minimum !== null) {
                    $minimum = (string) $minimum === '1' ? 'Yes' : 'No';
                }

                $actualValues[] = [
                    'property_key' => $propertyKey,
                    'property_name' => $definition['name'],
                    'unit' => $definition['unit'] === 'yes_no' ? '' : $definition['unit'],
                    'min_value' => $minimum,
                    'max_value' => $definition['max']
                        ? ($grade->{$definition['max']} ?? null)
                        : null,
                    'actual_value' => $actualValue,
                ];
            }

            DB::table('lab_results')->insert([
                'cust_id' => $purchaseOrderItem->cust_id,
                'purchase_order_item_id' => $validated['purchase_order_item_id'],
                'size_id' => $purchaseOrderItem->size_id,
                'grade_id' => $purchaseOrderItem->grade_id,
                'actual_value' => json_encode($actualValues),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $actualSubmitted = $this->hasSubmittedActualValues(
                (int) $purchaseOrderItem->id
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Actual values saved successfully.',
                'actual_submitted' => $actualSubmitted,
            ]);

        } catch (ValidationException $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Please correct the lab test values.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Something went wrong.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function hasSubmittedActualValues(int $purchaseOrderItemId): bool
    {
        $labResults = LabResult::query()
            ->where('purchase_order_item_id', $purchaseOrderItemId)
            ->whereNull('parent_id')
            ->lockForUpdate()
            ->get(['actual_value']);

        foreach ($labResults as $labResult) {
            $actualValues = $this->valuesByKey(
                $labResult->actual_value,
                ['actual_value', 'value']
            );

            foreach ($actualValues as $value) {
                if ($value !== null && trim((string) $value) !== '') {
                    return true;
                }
            }
        }

        return false;
    }
}
