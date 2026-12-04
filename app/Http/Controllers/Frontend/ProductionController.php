<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderitemReceiving;
use App\Models\SaleOrderItem;
use App\Models\WorkOrderLoss;
use App\Models\WorkOrderProcess;
use App\Models\Branch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductionController extends Controller
{
    private const PRODUCT_TYPE_OPERATIONS = [
        'bright_bar' => 'operation6',
        'hb_wire' => 'operation2',
        'hhb_wire' => 'operation5',
        'annealed_bar' => 'operation7',
        'bolt_rod' => 'operation8',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $productionHistory = $request->routeIs('production-history');

        if ($productionHistory) {
            $query = WorkOrderProcess::query()
                ->with([
                    'saleOrder.customer',
                    'saleOrderItem.saleOrder.customer',
                    'saleOrderItem.product',
                    'saleOrderItem.grade',
                    'saleOrderItem.size',
                ])
                ->where(function (Builder $statusQuery) {
                    $statusQuery->where('status', 'completed')
                        ->orWhere(function (Builder $activeQuery) {
                            $this->applyInProgressWorkOrderFilter($activeQuery);
                        });
                })
                ->whereHas('saleOrderItem.saleOrder');
        } else {
            // Count completed output in KG so partial work orders remain pending until the sale quantity is met.
            $productionOutputKg = <<<'SQL'
                CASE
                    WHEN COALESCE(completed_production.finished_pcs_weight, 0) > 0
                        THEN completed_production.finished_pcs_weight
                    WHEN completed_production.total_full_bundle_count IS NOT NULL
                        OR completed_production.lose_bundle_weight IS NOT NULL
                        THEN (
                            COALESCE(completed_production.total_full_bundle_count, 0)
                                * COALESCE(completed_production.fs_bundle_weight, 0)
                                + COALESCE(completed_production.lose_bundle_weight, 0)
                        ) * CASE
                            WHEN LOWER(COALESCE(completed_production.fs_bundle_unit, '')) IN ('2', 'ton', 'tons')
                                THEN 1000
                            ELSE 1
                        END
                    ELSE COALESCE(completed_production.material_send_for_work, 0) * 1000
                END
                SQL;
            $completedProductionKg = DB::table('work_orders_and_process as completed_production')
                ->selectRaw("COALESCE(SUM({$productionOutputKg}), 0)")
                ->whereColumn(
                    'completed_production.sale_order_item_id',
                    'sale_order_items.id'
                )
                ->where('completed_production.status', 'completed')
                ->whereNull('completed_production.delete_at');

            // Load production items with the related data needed by the listing.
            $query = SaleOrderItem::query()
                ->with(['saleOrder.customer', 'product', 'grade', 'size'])
                ->whereHas('saleOrder')
                ->whereExists(function ($receivingQuery) {
                    $receivingQuery
                        ->selectRaw('1')
                        ->from('poitem_receiving as receiving')
                        ->join('purchase_order_items as purchase_items', 'purchase_items.id', '=', 'receiving.purchase_order_item_id')
                        ->whereColumn('purchase_items.ref_saleorder_id', 'sale_order_items.sale_order_id')
                        ->whereColumn('purchase_items.grade_id', 'sale_order_items.grade_id')
                        ->whereNull('receiving.deleted_at')
                        ->where(function ($labEligibilityQuery) {
                            $labEligibilityQuery
                                ->where('receiving.lab_test', '2')
                                ->orWhere(function ($requiredLabQuery) {
                                    $requiredLabQuery
                                        ->where('receiving.lab_test', '1')
                                        ->whereExists(function ($labResultQuery) {
                                            $labResultQuery
                                                ->selectRaw('1')
                                                ->from('lab_results')
                                                ->whereColumn(
                                                    'lab_results.purchase_order_item_id',
                                                    'receiving.purchase_order_item_id'
                                                );
                                        });
                                });
                        });
                })
                ->whereRaw(
                    'COALESCE((' . $completedProductionKg->toSql() . '), 0) < CASE
                        WHEN sale_order_items.qty_type = ?
                            THEN COALESCE(sale_order_items.item_qty, 0)
                        ELSE COALESCE(sale_order_items.item_qty, 0) * 1000
                    END',
                    array_merge($completedProductionKg->getBindings(), [SaleOrderItem::QTY_KGS])
                );
        }

        // Validate listing inputs before adding them to the query.
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'created_on' => ['sometimes', 'array'],
            'created_on.0' => ['nullable', 'date_format:Y-m-d'],
            'created_on.1' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in($productionHistory ? ['under_process', 'completed'] : ['1', '2'])],
        ]);

        // Apply search across the sale item and its related order, customer, and product data.
        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(function ($query) use ($search, $productionHistory) {
                $itemQuery = $productionHistory ? 'saleOrderItem' : null;
                $itemIdColumn = $productionHistory ? 'sale_order_item_id' : 'sale_order_items.id';
                $saleOrderIdColumn = $productionHistory ? 'sale_order_id' : 'sale_order_items.sale_order_id';
                $remarksColumn = $productionHistory ? 'j_messages' : 'sale_order_items.item_remarks';

                $query->where($itemIdColumn, 'like', "%{$search}%")
                    ->orWhere($saleOrderIdColumn, 'like', "%{$search}%")
                    ->orWhere($remarksColumn, 'like', "%{$search}%")
                    ->orWhereHas('saleOrder', function ($saleOrderQuery) use ($search) {
                        $saleOrderQuery->where('customer_po_no', 'like', "%{$search}%")
                            ->orWhereHas('customer', function ($customerQuery) use ($search) {
                                $customerQuery->where('company_name', 'like', "%{$search}%")
                                    ->orWhere('cust_code', 'like', "%{$search}%");
                            });
                    })
                    ->orWhereHas($itemQuery ? 'saleOrderItem.product' : 'product', function ($productQuery) use ($search) {
                        $productQuery->where('product_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas($itemQuery ? 'saleOrderItem.grade' : 'grade', function ($gradeQuery) use ($search) {
                        $gradeQuery->where('grade_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas($itemQuery ? 'saleOrderItem.size' : 'size', function ($sizeQuery) use ($search) {
                        $sizeQuery->where('size_name', 'like', "%{$search}%");
                    });
            });
        }

        $createdOn = $filters['created_on'] ?? [];
        $startDate = $createdOn[0] ?? null;
        $endDate = $createdOn[1] ?? null;

        // Reject an invalid date range rather than silently returning an empty result.
        if ($startDate && $endDate && $endDate < $startDate) {
            throw ValidationException::withMessages([
                'created_on.1' => 'The end date must be on or after the start date.',
            ]);
        }

        if ($startDate) {
            $query->whereHas('saleOrder', function ($saleOrderQuery) use ($startDate) {
                $saleOrderQuery->whereDate('created_at', '>=', $startDate);
            });
        }

        if ($endDate) {
            $query->whereHas('saleOrder', function ($saleOrderQuery) use ($endDate) {
                $saleOrderQuery->whereDate('created_at', '<=', $endDate);
            });
        }

        // Apply the requested completion filter.
        if (isset($filters['status']) && $filters['status'] !== '') {
            if ($productionHistory) {
                if ($filters['status'] === 'under_process') {
                    $this->applyInProgressWorkOrderFilter($query);
                } else {
                    $query->where('status', 'completed');
                }
            } else {
                $query->where('s_marked_completed', (int) $filters['status']);
            }
        }

        /* Sorting */
        // Whitelist sortable columns to keep ordering predictable.
        $sortBy = $request->get('sort_by', 'id');
        $sortOrder = $request->get('sort_order', 'desc');

        $allowedSortColumns = $productionHistory
            ? ['id', 'created_at']
            : ['id', 'created_at', 'item_qty', 'dispatch_qty', 'dispatched_qty', 'pending_qty', 's_marked_completed'];

        if (!in_array($sortBy, $allowedSortColumns, true)) {
            $sortBy = 'id';
        }

        $sortOrder = $sortOrder === 'asc' ? 'asc' : 'desc';

        /* Pagination */
        // Limit pagination to supported page sizes.
        $perPage = (int) $request->get('per_page', 10);

        if (!in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $listing = $query
            ->orderBy(
                ($productionHistory ? 'work_orders_and_process.' : 'sale_order_items.') . $sortBy,
                $sortOrder
            )
            ->paginate($perPage)
            ->withQueryString();

        if (!$productionHistory) {
            // Add receipt totals and first available lot metadata for the modal.
            $this->addReceivingTotals($listing->getCollection());
        }

        /* AJAX Request */
        // Return refreshed table rows for AJAX-driven listing updates.
        if ($request->ajax()) {
            $html = view('productions.listingLoop', compact('listing', 'productionHistory'))->render();

            return response()->json([
                'status' => true,
                'html' => $html,
                'page' => $listing->currentPage(),
                'counter' => $listing->perPage(),
                'count' => $listing->total(),
                'lastPage' => $listing->lastPage(),
                'pagination' => $listing->links('pagination::bootstrap-5')->toHtml(),
            ], 200);
        }

        /* Normal Request */
        // Render the full listing for normal page requests.
        return view('productions.index', compact('listing', 'productionHistory'));
    }

    public function sendForWorkMaterial(Request $request, int $saleOrderItemId, $saleOrderId = null)
    {
        // Resolve the requested item and verify the optional order ID.
        $saleOrderItem = SaleOrderItem::query()
            ->with('saleOrder')
            ->whereHas('saleOrder')
            ->findOrFail($saleOrderItemId);

        if ($saleOrderId !== null && (int) $saleOrderId !== (int) $saleOrderItem->sale_order_id) {
            abort(404);
        }

        // Validate quantities and remarks submitted by the modal.
        $validated = $request->validate([
            'send_work_qty' => ['required', 'numeric', 'decimal:0,3', 'min:0'],
            'send_rm_qty' => ['required', 'numeric', 'decimal:0,3', 'min:0.01'],
            'remarks' => ['nullable', 'string'],
            'submission_token' => ['required', 'uuid'],
        ]);

        // Lock and allocate receipt rows in the same transaction as work-order creation.
        $workOrder = DB::transaction(function () use ($validated, $saleOrderItem, $request) {
            // Serialize submissions for this sale item before checking the idempotency token.
            $lockedSaleOrderItem = SaleOrderItem::query()
                ->with(['saleOrder.items', 'product'])
                ->whereKey($saleOrderItem->id)
                ->lockForUpdate()
                ->firstOrFail();
            $existingWorkOrder = WorkOrderProcess::query()
                ->where('submission_token', $validated['submission_token'])
                ->first();

            if ($existingWorkOrder) {
                if ((int) $existingWorkOrder->sale_order_item_id !== (int) $lockedSaleOrderItem->id) {
                    throw ValidationException::withMessages([
                        'submission_token' => 'This submission token has already been used.',
                    ]);
                }

                return $existingWorkOrder;
            }

            // Find purchase items linked to this sale order and the item's grade.
            $purchaseOrderItems = $this->purchaseOrderItemsFor($lockedSaleOrderItem, $lockedSaleOrderItem->saleorder->id)
                ->where('grade_id', $lockedSaleOrderItem->grade_id)
                ->orderBy('id')
                ->get();

            if ($purchaseOrderItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'send_rm_qty' => 'No purchase order items match this sale order item grade.',
                ]);
            }

            // Lock matching received lots to prevent concurrent submissions from overusing stock.
            $receivings = PurchaseOrderitemReceiving::query()
                ->whereNull('deleted_at')
                ->whereIn('purchase_order_item_id', $purchaseOrderItems->modelKeys())
                ->where('grade_id', $lockedSaleOrderItem->grade_id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Ensure the work quantity does not exceed the matching grade's received quantity.
            $receivedCents = $receivings->sum(
                fn ($receiving) => ((float) $receiving->received_qty * 100)
            );
            $workQuantityThousandths = ((float) $validated['send_work_qty'] * 1000);
            if ($workQuantityThousandths > $receivedCents * 10) {
                throw ValidationException::withMessages([
                    'send_work_qty' => 'The quantity for work cannot exceed the purchase received quantity.',
                ]);
            }

            // Calculate the remaining usable quantity from each received lot.
            $requestedCents = ((float) $validated['send_rm_qty'] * 100);
            $availableCents = $receivings->sum(function ($receiving) {
                $receivedCents = ((float) $receiving->received_qty * 100);
                $usedCents = ((float) ($receiving->production_used_qty ?? 0) * 100);

                return max(0, $receivedCents - $usedCents);
            });

            if ($requestedCents > $availableCents) {
                throw ValidationException::withMessages([
                    'send_rm_qty' => 'The requested quantity exceeds the available received quantity for this purchase order item and grade.',
                ]);
            }

            // Allocate raw material oldest-first and retain the first lot's heat/vehicle data.
            $remainingCents = $requestedCents;
            $firstAllocatedReceiving = null;
            foreach ($receivings as $receiving) {
                if ($remainingCents === 0) {
                    break;
                }

                $receivedCents = (int) ((float) $receiving->received_qty * 100);
                $usedCents = (int) ((float) ($receiving->production_used_qty ?? 0) * 100);
                $rowAvailableCents = max(0, $receivedCents - $usedCents);
                $allocatedCents = min($remainingCents, $rowAvailableCents);

                if ($allocatedCents > 0) {
                    $firstAllocatedReceiving ??= $receiving;
                    $receiving->production_used_qty = ($usedCents + $allocatedCents) / 100;
                    $receiving->save();
                    $remainingCents -= $allocatedCents;
                }
            }

            $allocatedPurchaseOrderItem = $purchaseOrderItems->firstWhere(
                'id',
                $firstAllocatedReceiving->purchase_order_item_id
            );

            // Create one work-order row; each later operation updates this same record.
            return WorkOrderProcess::create([
                'sale_order_id' => $lockedSaleOrderItem->sale_order_id,
                'sale_order_item_id' => $lockedSaleOrderItem->id,
                'purchase_order_id' => $allocatedPurchaseOrderItem->purchase_order_id,
                'po_item_id' => $allocatedPurchaseOrderItem->id,
                'grade_id' => $lockedSaleOrderItem->grade_id,
                'size_id' => $lockedSaleOrderItem->size_id,
                'vehicle_id' => $firstAllocatedReceiving?->vehical_id,
                'material_send_for_work' => $validated['send_rm_qty'],
                'pending_raw_material' => ($availableCents - $requestedCents) / 100,
                'heat_no' => $firstAllocatedReceiving?->genrated_heat_no,
                'j_messages' => $validated['remarks'] ?? null,
                'total_operation_perfome' => self::PRODUCT_TYPE_OPERATIONS[$lockedSaleOrderItem->product?->product_type] ?? null,
                'status' => 'under_process',
                'current_operation' => 1,
                'created_by' => $request->user()->id,
                'submission_token' => $validated['submission_token'],
                'fs_size' => $lockedSaleOrderItem->size?->size_name ?? $lockedSaleOrderItem->size_unit,
                'fs_size_unit' => $lockedSaleOrderItem->size_unit,
                'fs_bundle_weight' => $lockedSaleOrderItem->fs_bundle_weight,
                'fs_bundle_unit' => $this->bundleUnitLabel($lockedSaleOrderItem->fs_bundle_unit),
            ]);
        });

        $saleOrderItem->loadMissing('product');
        $workflowUrl = route('productions.workflow', ['workOrder' => $workOrder->id]);

        return response()->json([
            'status' => true,
            'message' => 'Work order created successfully.',
            'work_order_id' => $workOrder->id,
            'available_qty' => $workOrder->pending_raw_material,
            'heat_no' => $workOrder->heat_no,
            'vehicle_id' => $workOrder->vehicle_id,
            'total_operation_perfome' => $workOrder->total_operation_perfome,
            'workflow_url' => $workflowUrl,
        ], 201);
    }

    public function workflow(WorkOrderProcess $workOrder)
    {
        // pr($workOrder->saleOrderItem->toArray()); die;
        $workOrder->load([
            'saleOrderItem.product',
            'saleOrderItem.grade',
            'saleOrderItem.size',
            'saleOrderItem.saleOrder.customer',
            'saleOrderItem.losses',
        ]);
        abort_unless($workOrder->saleOrderItem, 404);

        $view = match ($workOrder->saleOrderItem->product?->product_type) {
            'bright_bar' => 'productions.workOrderProcess.brightBar',
            'hb_wire'    => 'productions.workOrderProcess.hbWire',
            'hhb_wire'   => 'productions.workOrderProcess.hhbWire',
            'annealed_bar' => 'productions.workOrderProcess.anealingBrightBar',
            'bolt_rod'     => 'productions.workOrderProcess.boldRoad',
            default      => abort(404),
        };
        $totalNonRecScrap = $workOrder->saleOrderItem->losses->where('scrap_type', 2)->sum('loss_weight');
        $totalRecScrap = $workOrder->saleOrderItem->losses->where('scrap_type', 1)->sum('loss_weight');
        $adjScrap = $workOrder->saleOrderItem->losses->sum('adjustable_material');

        // pr($workOrder->id); die;
        $lossWeight = WorkOrderLoss::where('work_order_id', $workOrder->id)
                    ->where('stage_name', 'bedsawcut')
                    ->value('loss_weight');
        return view($view, [
            'workOrder'         => $workOrder,
            'saleOrderItem'     => $workOrder->saleOrderItem,
            'currentOperation'  => (int) ($workOrder->current_operation ?: 1),
            'totalNonRecScrap'  => @$totalNonRecScrap ?? 0,
            'totalRecScrap'     => @$totalRecScrap ?? 0,
            'adjScrap'          => @$adjScrap ?? 0,
            'lossWeight'        => @$lossWeight ?? 0,
        ]);
    }

    public function completeOperation(Request $request, WorkOrderProcess $workOrder, int $operation)
    {
        $workOrder->loadMissing(['saleOrderItem.product', 'saleOrderItem.size']);
        abort_unless($workOrder->saleOrderItem, 404);

        // Product type ke hisaab se uska apna function chalega.
        match ($workOrder->saleOrderItem->product?->product_type) {
            'bright_bar' => $this->brightBarProduction($request, $workOrder, $operation),
            'hb_wire' => $this->hbWireProduction($request, $workOrder, $operation),
            'hhb_wire' => $this->hhbWireProduction($request, $workOrder, $operation),
            'annealed_bar' => $this->annealingBrightBarProduction($request, $workOrder, $operation),
            'bolt_rod' => $this->boldRoadProduction($request, $workOrder, $operation),
            default => abort(404),
        };

        $workOrder->refresh();
        if ($workOrder->status === 'completed') {
            return redirect()
                ->route('productions.bundle-stickers', ['workOrder' => $workOrder->id])
                ->with('success', "Operation {$operation} completed successfully. Bundle stickers are ready.");
        }

        return redirect()
            ->route('productions.workflow', ['workOrder' => $workOrder->id])
            ->with('success', "Operation {$operation} completed successfully.");
    }

    public function bundleStickers(WorkOrderProcess $workOrder)
    {
        $workOrder->load([
            'saleOrderItem.product',
            'saleOrderItem.grade',
            'saleOrderItem.size',
        ]);
        abort_unless($workOrder->status === 'completed' && $workOrder->saleOrderItem, 404);
        $branches = Branch::getAll(1) ?? [];
        $stickerCompany = [
            'company_name' => $branches['company_name'] ?? '',
            'logo' => $branches['logo'] ?? null,
            'phone' => $branches['phone'] ?? '',
            'address' => $branches['address'] ?? '',
            'certificate_desc' => $branches['certificate_desc'] ?? '',
        ];

        $saleOrderItem = $workOrder->saleOrderItem;
        $productType = $saleOrderItem->product?->product_type;
        $productName = $saleOrderItem->product?->product_name ?? str($productType ?? 'Product')->replace('_', ' ')->title()->toString();
        $gradeName = $saleOrderItem->grade?->grade_name ?? '-';
        $size = $saleOrderItem->size?->size_name ?? $workOrder->final_fs_observed_size ?? $workOrder->fs_size ?? $workOrder->fs_observed_size ?? '-';
        $sizeUnit = $workOrder->final_fs_observed_unit ?? $workOrder->fs_observed_unit ?? $workOrder->fs_size_unit ?? $saleOrderItem->size_unit;
        $sizeLabel = trim($size . ($sizeUnit && $size !== '-' ? ' ' . $sizeUnit : ''));
        $bundleRows = [];

        if ($productType === 'bolt_rod') {
            $boxCount = max(0, (int) ($workOrder->no_of_boxes ?? 0));
            $looseBoxCount = max(0, (int) ($workOrder->loss_box_count ?? 0));
            $piecesPerBox = max(0, (int) ($workOrder->pcs_per_box ?? 0));
            $loosePieces = max(0, (int) ($workOrder->loss_box_pcs ?? 0));
            $pieceWeight = (float) ($workOrder->per_pcs_weight ?? 0);

            if ($boxCount + $looseBoxCount > 0 && $pieceWeight <= 0) {
                abort(422, 'A positive per-piece weight is required to generate bolt rod box stickers.');
            }

            for ($boxNumber = 1; $boxNumber <= $boxCount; $boxNumber++) {
                $pieces = $piecesPerBox;
                if ($looseBoxCount === 0 && $boxNumber === $boxCount) {
                    $pieces += $loosePieces;
                }

                $bundleRows[] = [
                    'type' => 'full',
                    'weight' => $pieceWeight * $pieces,
                    'unit' => 'KG',
                    'pieces' => $pieces,
                ];
            }

            for ($looseBoxNumber = 0; $looseBoxNumber < $looseBoxCount; $looseBoxNumber++) {
                $bundleRows[] = [
                    'type' => 'loose',
                    'weight' => $pieceWeight * $loosePieces,
                    'unit' => 'KG',
                    'pieces' => $loosePieces,
                ];
            }
        } else {
            $fullBundleCount = max(0, (int) ($workOrder->total_full_bundle_count ?? 0));
            $looseBundleCount = max(0, (int) ($workOrder->lose_bundle_count ?? 0));
            $fullBundleWeight = (float) ($workOrder->fs_bundle_weight ?? 0);
            $bundleUnit = $this->bundleUnitLabel($workOrder->fs_bundle_unit);

            if (($fullBundleCount > 0 || $looseBundleCount > 0) && ($fullBundleWeight <= 0 || $bundleUnit === null)) {
                abort(422, 'A positive bundle weight and a valid bundle unit are required to generate stickers.');
            }

            for ($bundleNumber = 0; $bundleNumber < $fullBundleCount; $bundleNumber++) {
                $bundleRows[] = [
                    'type' => 'full',
                    'weight' => $fullBundleWeight,
                    'unit' => $bundleUnit,
                    'pieces' => null,
                ];
            }

            $looseBundleWeight = (float) ($workOrder->lose_bundle_weight ?? 0);
            $looseBundleUnit = in_array($productType, ['bright_bar', 'annealed_bar'], true) && $bundleUnit === 'Tons'
                ? 'KG'
                : $bundleUnit;

            for ($bundleNumber = 0; $bundleNumber < $looseBundleCount; $bundleNumber++) {
                $bundleRows[] = [
                    'type' => 'loose',
                    'weight' => $looseBundleWeight,
                    'unit' => $looseBundleUnit,
                    'pieces' => null,
                ];
            }
        }

        $totalBundles = count($bundleRows);
        $stickers = [];

        foreach ($bundleRows as $index => $bundle) {
            $number = $index + 1;
            $weight = round((float) $bundle['weight'], 3);
            $bundleNumber = "{$number} / {$totalBundles}";
            $weightLabel = _rz($weight) . ' ' . $bundle['unit']
                . ($bundle['type'] === 'loose' ? ' (L)' : '');
            $qrPayload = [
                'schema' => 'ttc.bundle-sticker.v1',
                'company' => [
                    'name' => $stickerCompany['company_name'],
                    'phone' => $stickerCompany['phone'],
                ],
                'work_order' => [
                    'id' => (int) $workOrder->id,
                    'sale_order_id' => (int) $workOrder->sale_order_id,
                ],
                'product' => [
                    'name' => $productName,
                    'type' => $productType,
                    'grade' => $gradeName,
                    'size' => $sizeLabel,
                ],
                'bundle' => [
                    'number' => $number,
                    'total' => $totalBundles,
                    'type' => $bundle['type'],
                    'weight' => $weight,
                    'unit' => $bundle['unit'],
                    'pieces' => $bundle['pieces'],
                    'heat_number' => $workOrder->heat_no,
                ],
            ];
            $qrPayload['scan_text'] = implode("\n", [
                'BUNDLE STICKER',
                'Company: ' . $stickerCompany['company_name'],
                'Work Order: ' . $workOrder->id,
                'Sale Order: ' . $workOrder->sale_order_id,
                'Product: ' . $productName,
                'Grade: ' . $gradeName,
                'Size: ' . $sizeLabel,
                'Bundle: ' . $bundleNumber . ' (' . strtoupper($bundle['type']) . ')',
                'Weight: ' . $weightLabel,
                'Heat No: ' . ($workOrder->heat_no ?: '-'),
            ]);
            $qrPayload['scan_url'] = URL::signedRoute('productions.bundle-stickers.scan', [
                'company' => $stickerCompany['company_name'],
                'work_order' => $workOrder->id,
                'sale_order' => $workOrder->sale_order_id,
                'product' => $productName,
                'grade' => $gradeName,
                'size' => $sizeLabel,
                'bundle' => $bundleNumber,
                'type' => $bundle['type'],
                'weight' => number_format($weight, 3, '.', ''),
                'unit' => $bundle['unit'],
                'heat' => $workOrder->heat_no ?: '-',
                'pieces' => $bundle['pieces'] ?? '',
            ]);

            $stickers[] = [
                'number' => $bundleNumber,
                'weight' => $weightLabel,
                'type' => $bundle['type'],
                'pieces' => $bundle['pieces'],
                'qrPayload' => $qrPayload,
            ];
        }
        return view('productions.bundleStickers', compact(
            'workOrder',
            'productName',
            'gradeName',
            'sizeLabel',
            'stickers',
            'stickerCompany'
        ));
    }

    public function showScannedBundle(Request $request)
    {
        $bundle = $request->validate([
            'company' => ['required', 'string', 'max:255'],
            'work_order' => ['required', 'integer'],
            'sale_order' => ['required', 'integer'],
            'product' => ['required', 'string', 'max:255'],
            'grade' => ['required', 'string', 'max:255'],
            'size' => ['required', 'string', 'max:255'],
            'bundle' => ['required', 'string', 'max:50'],
            'type' => ['required', Rule::in(['full', 'loose'])],
            'weight' => ['required', 'numeric', 'min:0'],
            'unit' => ['required', 'string', 'max:20'],
            'heat' => ['nullable', 'string', 'max:255'],
            'pieces' => ['nullable', 'integer', 'min:0'],
        ]);

        return view('productions.scannedBundle', compact('bundle'));
    }

    private function brightBarProduction(Request $request, WorkOrderProcess $workOrder, int $operation): void
    {
        $finalOperation = 6;
        abort_unless($operation >= 1 && $operation <= $finalOperation, 404);

        // Validation (readonly SO values request se nahi liye jaate)
        $validated = match ($operation) {
            1 => $request->validate([
                'surface_process' => ['required', Rule::in(['shot_blasting', 'acid_pickling'])],
            ]),
            2 => $request->validate([
                'pointing' => ['required', 'integer', Rule::in([1, 2])],
            ]),
            3 => $request->validate([
                'fs_size' => 'required',
                'fs_size_unit' => ['required', Rule::in(['MM', 'THOU'])],
                'fs_observed_size' => 'required',
                'fs_observed_unit' => ['required', Rule::in(['MM', 'THOU'])],
            ]),
            4 => $request->validate([
                'point_discard' => ['required', 'integer', Rule::in([1, 2])],
            ]),
            5 => $request->validate([
                'straightening' => ['required', 'integer', Rule::in([1, 2])],
            ]),
            6 => $request->validate([
                // 'final_observed_size' => 'required',
                // 'final_observed_unit' => ['required', Rule::in(['MM', 'THOU'])],
                'recoverable_scrap' => ['nullable', 'numeric', 'min:0', 'decimal:0,4'],
                'finished_material' => ['nullable', 'numeric', 'min:0', 'decimal:0,4'],
                'reco_scrap' => ['nullable', 'numeric', 'min:0', 'decimal:0,4'],
            ]),
        };

        DB::transaction(function () use ($request, $workOrder, $operation, $validated, $finalOperation) {
            $lockedWorkOrder = $this->lockWorkOrderAtOperation($workOrder, $operation);

            // Operation pehle hi complete ho chuka hai (double submit / refresh).
            if ($lockedWorkOrder === null) {
                return;
            }

            // Save (yes = 1, no = 2)
            switch ($operation) {
                case 1:
                    $lockedWorkOrder->shot_blasting = $validated['surface_process'] === 'shot_blasting' ? 1 : 2;
                    $lockedWorkOrder->acid_pickling = $validated['surface_process'] === 'acid_pickling' ? 1 : 2;
                    break;

                case 2:
                    $lockedWorkOrder->pointing = (int) $validated['pointing'];
                    break;

                case 3:
                    $lockedWorkOrder->fs_size = $validated['fs_size'];
                    $lockedWorkOrder->fs_size_unit = $validated['fs_size_unit'];
                    $lockedWorkOrder->fs_observed_size = $validated['fs_observed_size'];
                    $lockedWorkOrder->fs_observed_unit = $validated['fs_observed_unit'];
                    break;

                case 4:
                    $lockedWorkOrder->point_discard = (int) $validated['point_discard'];
                    break;

                case 5:
                    $lockedWorkOrder->straightening = (int) $validated['straightening'];
                    break;

                case 6:
                    // $lockedWorkOrder->final_observed_size = $validated['final_observed_size'];
                    // $lockedWorkOrder->final_observed_unit = $validated['final_observed_unit'];
                    // $lockedWorkOrder->pcs_per_bundle = (int) $validated['pcs_per_bundle'];

                    $request->merge([
                        'processtype' => 'bendsawcut',
                        'workStatus' => 'operation6',
                        'product_type' => 'bright_bar',
                        'recoverable_scrap' => $validated['recoverable_scrap'] ?? 0,
                        'finished_material' => $validated['finished_material'] ?? 0,
                    ]);
                    calculateProductionScrap($request, $lockedWorkOrder);

                    $enteredRecoverableScrapKg = $this->truncateToThreeDecimals(
                        (float) ($request->input('recoverable_scrap', $request->input('reco_scrap', 0)) ?? 0)
                    );
                    $dbRecoverableScrapKg = $this->truncateToThreeDecimals(
                        (float) WorkOrderLoss::query()
                            ->join('work_orders_and_process as wop', 'wop.id', '=', 'work_order_loss.work_order_id')
                            ->where('wop.sale_order_id', $lockedWorkOrder->sale_order_id)
                            ->where('work_order_loss.scrap_type', 1)
                            ->sum(DB::raw('COALESCE(work_order_loss.loss_weight, 0)'))
                    );

                    if ($enteredRecoverableScrapKg > $dbRecoverableScrapKg) {
                        $additionalScrapKg = $this->truncateToThreeDecimals(
                            $enteredRecoverableScrapKg - $dbRecoverableScrapKg
                        );
                        $request->merge([
                            'processtype' => 'misc',
                            'workStatus' => 'operation6',
                            'product_type' => 'brightbar',
                            'misc' => $additionalScrapKg,
                            'finish_qty' => max(0, $this->truncateToThreeDecimals((float) ($request->input('finished_material') ?? 0))),
                        ]);
                        calculateProductionScrap($request, $lockedWorkOrder);
                    } elseif ($enteredRecoverableScrapKg < $dbRecoverableScrapKg) {
                        $remainingAdjustmentKg = $this->truncateToThreeDecimals(
                            $dbRecoverableScrapKg - $enteredRecoverableScrapKg
                        );
                        $recoverableLosses = WorkOrderLoss::query()
                            ->join('work_orders_and_process as wop', 'wop.id', '=', 'work_order_loss.work_order_id')
                            ->where('wop.sale_order_id', $lockedWorkOrder->sale_order_id)
                            ->where('work_order_loss.scrap_type', 1)
                            ->orderBy('work_order_loss.id')
                            ->lockForUpdate()
                            ->get();

                        foreach ($recoverableLosses as $recoverableLoss) {
                            if ($remainingAdjustmentKg <= 0) {
                                break;
                            }

                            $previousAdjustmentKg = $this->truncateToThreeDecimals((float) ($recoverableLoss->adjustable_material ?? 0));
                            $adjustableLossKg = max(0, $this->truncateToThreeDecimals((float) $recoverableLoss->loss_weight - $previousAdjustmentKg));
                            $adjustmentKg = min($remainingAdjustmentKg, $adjustableLossKg);

                            if ($adjustmentKg <= 0) {
                                continue;
                            }

                            $recoverableLoss->adjustable_material = $this->truncateToThreeDecimals($previousAdjustmentKg + $adjustmentKg);
                            $recoverableLoss->weight_after_adjustable_material = $this->truncateToThreeDecimals(
                                (float) ($recoverableLoss->weight_after_adjustable_material ?? $recoverableLoss->weight_after_loss ?? 0) + $adjustmentKg
                            );
                            $recoverableLoss->save();

                            $remainingAdjustmentKg = $this->truncateToThreeDecimals($remainingAdjustmentKg - $adjustmentKg);
                        }
                    }

                    $finalFinishedMaterialKg = $this->truncateToThreeDecimals(
                        (float) ($validated['finished_material'] ?? 0)
                    );
                    $this->calculateBundles($lockedWorkOrder, $finalFinishedMaterialKg);
                    $bundleUnit = $this->bundleUnitLabel($lockedWorkOrder->fs_bundle_unit);
                    if ($bundleUnit === 'Tons') {
                        $lockedWorkOrder->lose_bundle_weight = $this->truncateToThreeDecimals(
                            (float) $lockedWorkOrder->lose_bundle_weight * 1000
                        );
                    }
                    break;
            }

            if ($operation !== 6) {
                $scrapProcess = match ($operation) {
                    1 => 'shotblastingAcidPickling',
                    2 => 'pointing',
                    4 => 'pointing_discard',
                    default => null,
                };
                if ($scrapProcess !== null) {
                    $request->merge([
                        'processtype' => $scrapProcess,
                        'workStatus' => 'operation' . $operation,
                        'product_type' => 'bright_bar',
                    ]);
                }

                calculateProductionScrap($request, $lockedWorkOrder);
            }

            $lockedWorkOrder->status = $operation === $finalOperation ? 'completed' : 'under_process';
            $lockedWorkOrder->current_operation = $operation + 1;
            // pr($lockedWorkOrder->toArray); die;
            $lockedWorkOrder->save();
        });
    }

    /**
     * HB Wire (product_type = 2): operations 1 to 2.
     */
    private function hbWireProduction(Request $request, WorkOrderProcess $workOrder, int $operation): void
    {
        $finalOperation = 2;
        abort_unless($operation >= 1 && $operation <= $finalOperation, 404);
        // Validation
        $validated = match ($operation) {
            1 => $request->validate([
                'acid_pickling' => ['nullable', Rule::in(['1'])],
                'phosphating' => ['nullable', Rule::in(['1'])],
                'acid_remarks' => ['nullable', 'string', 'max:255'],
            ]),
            2 => $request->validate([
                'pcsfsbndle' => ['required', 'integer', 'min:0'],
                'misc' => ['nullable'],
                'fs_size' => 'required',
                'fs_size_unit' => ['required', Rule::in(['MM', 'THOU'])],
                'fs_observed_size' => 'required',
                'fs_observed_unit' => ['required', Rule::in(['MM', 'THOU'])],

                'rm_observed_size' => 'required',
                'rm_observed_unit' => ['required', Rule::in(['MM', 'THOU'])],
                'rm_size' => 'required',
                'rm_size_unit' => ['required', Rule::in(['MM', 'THOU'])],
            ]),
        };

        // Acid pickling aur phosphating mein se exactly ek select hona chahiye.
        if ($operation === 1 && !isset($validated['acid_pickling']) && !isset($validated['phosphating']))
        {
            throw ValidationException::withMessages([
                'acid_pickling' => 'Select acid pickling or phosphating before completing this operation.',
            ]);
        }

        DB::transaction(function () use ($request, $workOrder, $operation, $validated, $finalOperation) {
            $lockedWorkOrder = $this->lockWorkOrderAtOperation($workOrder, $operation);

            if ($lockedWorkOrder === null) {
                return;
            }

            // Save
            switch ($operation) {
                case 1:
                    // 1 = acid pickling, 2 = phosphating
                    case 1:
                        // Checkbox select ho to 1, warna 2
                        $lockedWorkOrder->acid_pickling = isset($validated['acid_pickling']) ? 1 : 2;
                        $lockedWorkOrder->phosphating   = isset($validated['phosphating']) ? 1 : 2;
                        $lockedWorkOrder->acid_remarks   = isset($validated['acid_remarks']) ? 1 : 2;
                    break;
                case 2:
                        $lockedWorkOrder->fs_observed_size  = $validated['fs_observed_size'];
                        $lockedWorkOrder->fs_observed_unit  = $validated['fs_observed_unit'];
                        $lockedWorkOrder->fs_size           = $validated['fs_size'];
                        $lockedWorkOrder->fs_size_unit      = $validated['fs_size_unit'];

                        $lockedWorkOrder->rm_observed_size  = $validated['rm_observed_size'];
                        $lockedWorkOrder->rm_observed_unit  = $validated['rm_observed_unit'];
                        $lockedWorkOrder->rm_size           = $validated['rm_size'];
                        $lockedWorkOrder->rm_size_unit      = $validated['rm_size_unit'];

                        $bundleUnit = $this->bundleUnitLabel($lockedWorkOrder->fs_bundle_unit);
                        $bundleWeight = (float) $lockedWorkOrder->fs_bundle_weight;
                        if ($bundleWeight <= 0 || $bundleUnit === null) {
                            throw ValidationException::withMessages([
                                'fs_bundle_weight' => 'A positive bundle weight and a valid bundle unit are required.',
                            ]);
                        }

                        $bundleWeightKg = $this->truncateToThreeDecimals($bundleWeight * ($bundleUnit === 'KG' ? 1 : 1000));
                        $initialWeightKg = $this->truncateToThreeDecimals((float) $lockedWorkOrder->material_send_for_work * 1000);

                        $nonRecoverableScrapKg = $this->truncateToThreeDecimals(
                            (float) WorkOrderLoss::query()
                                ->where('work_order_id', $lockedWorkOrder->id)
                                // ->where('scrap_type', 2)
                                ->sum('loss_weight')
                        );
                        $availableWeightKg = $this->truncateToThreeDecimals($initialWeightKg - $nonRecoverableScrapKg);

                        if ($bundleWeightKg <= 0 || $availableWeightKg <= 0) {
                            throw ValidationException::withMessages([
                                'fs_bundle_weight' => 'A positive quantity of raw material must be available for bundling.',
                            ]);
                        }

                        $maxFullBundleCount = (int) floor(($availableWeightKg + 0.000000001) / $bundleWeightKg);
                        $initialLooseWeightKg = $this->truncateToThreeDecimals($availableWeightKg - ($maxFullBundleCount * $bundleWeightKg));
                        $requestedFullBundleCount = (int) $validated['pcsfsbndle'];
                        $miscWeightKg = $this->truncateToThreeDecimals((float) ($validated['misc'] ?? 0));
                        $fullBundleCount = min($requestedFullBundleCount, $maxFullBundleCount);

                        if ($requestedFullBundleCount < $maxFullBundleCount) {
                            $selectedBundlesWeightKg = $this->truncateToThreeDecimals($fullBundleCount * $bundleWeightKg);
                            if ($miscWeightKg > $selectedBundlesWeightKg) {
                                throw ValidationException::withMessages([
                                    'misc' => 'Miscellaneous scrap cannot exceed the selected bundle weight.',
                                ]);
                            }

                            $finishedWeightKg = $this->truncateToThreeDecimals($selectedBundlesWeightKg - $miscWeightKg);
                            $looseWeightKg = 0;
                        } else {
                            if ($miscWeightKg > $initialLooseWeightKg) {
                                throw ValidationException::withMessages([
                                    'misc' => 'Miscellaneous scrap cannot exceed the available loose material.',
                                ]);
                            }

                            $looseWeightKg = $this->truncateToThreeDecimals($initialLooseWeightKg - $miscWeightKg);
                            $finishedWeightKg = $this->truncateToThreeDecimals(($fullBundleCount * $bundleWeightKg) + $looseWeightKg);
                        }

                        $miscScrapKg = $this->truncateToThreeDecimals($availableWeightKg - $finishedWeightKg);

                        $lockedWorkOrder->fs_bundle_unit = $bundleUnit;
                        $lockedWorkOrder->total_full_bundle_count = $fullBundleCount;
                        $lockedWorkOrder->lose_bundle_count = $looseWeightKg > 0 ? 1 : 0;
                        $lockedWorkOrder->lose_bundle_weight = $bundleUnit === 'KG'
                            ? $looseWeightKg
                            : $this->truncateToThreeDecimals($looseWeightKg / 1000);

                        if ($miscScrapKg > 0) {
                            $request->merge([
                                'processtype' => 'misc',
                                'workStatus' => 'operation2',
                                'product_type' => 'hbwire',
                                'misc' => $miscScrapKg,
                                'finish_qty' => $finishedWeightKg,
                            ]);
                            calculateProductionScrap($request, $lockedWorkOrder);
                        }
                    break;
            }

            if ($operation === 1) {
                calculateProductionScrap($request, $lockedWorkOrder);
            }

            $lockedWorkOrder->status = $operation === $finalOperation ? 'completed' : 'under_process';
            $lockedWorkOrder->current_operation = $operation + 1;
            $lockedWorkOrder->save();
        });
    }

    /**
     * HHB Wire (product_type = 3): operations 1 to 5.
     *  1 Acid Pickling | Phosphating
     *  2 Wire Drawing
     *  3 Heat Treatment
     *  4 Acid Pickling | Phosphating (2nd)
     *  5 Wire Drawing (Final Pass)
     */
    private function hhbWireProduction(Request $request, WorkOrderProcess $workOrder, int $operation): void
    {
        $finalOperation = 5;
        abort_unless($operation >= 1 && $operation <= $finalOperation, 404);

        $sizeUnits = Rule::in(['MM', 'THOU']);
        $hardnessUnits = Rule::in(['BHN', 'HRC']);

        // Validation (readonly fields jaise SO size/bundle weight request se nahi liye jaate)
        $validated = match ($operation) {
            1 => $request->validate([
                'acid_pickling' => ['nullable', Rule::in(['1'])],
                'phosphating' => ['nullable', Rule::in(['1'])],
                'acid_remarks' => ['nullable', 'string', 'max:255'],
            ]),
            2 => $request->validate([
                'final_bundle_count' => ['required', 'integer', 'min:1'],

                'fs_size' => 'required',
                'fs_size_unit' => ['required', $sizeUnits],
                'fs_observed_size' => 'required',
                'fs_observed_unit' => ['required', $sizeUnits],

                'rm_observed_size' => 'required',
                'rm_observed_unit' => ['required', $sizeUnits],
                'rm_size' => 'required',
                'rm_size_unit' => ['required', $sizeUnits],
            ]),
            3 => $request->validate([
                'batch_no' => ['required', 'string', 'max:50'],
                'hardness' => 'nullable',
                'hardness_unit' => ['nullable', 'required_with:hardness', $hardnessUnits],
                'hardness_observed' => 'required',
                'hardness_observed_unit' => ['required', $hardnessUnits],
            ]),
            4 => $request->validate([
                'second_acid_pickling' => ['nullable', Rule::in(['1'])],
                'second_phosphating' => ['nullable', Rule::in(['1'])],
                // 'batch_no_old' => ['nullable', 'string', 'max:50'],
                'second_acid_remarks' => ['nullable', 'string', 'max:255'],
            ]),
            5 => $request->validate([
                'misc_bundle_weight' => ['nullable', 'numeric', 'min:0', 'decimal:0,3'],
                'manage_misc_scrap' => ['nullable', 'numeric', 'min:0', 'decimal:0,3'],
                /* 'first_draw_observed_size' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
                'first_draw_observed_unit' => ['required', $sizeUnits], */
                'final_observed_size' => 'required',
                'final_observed_unit' => ['required', $sizeUnits],
            ]),
        };

        DB::transaction(function () use ($request, $workOrder, $operation, $validated, $finalOperation) {
            $lockedWorkOrder = $this->lockWorkOrderAtOperation($workOrder, $operation);

            // Operation pehle hi complete ho chuka hai (double submit / refresh).
            if ($lockedWorkOrder === null) {
                return;
            }

            // Save (checkbox: selected = 1, otherwise 2)
            switch ($operation) {
                case 1:
                    $lockedWorkOrder->acid_pickling = isset($validated['acid_pickling']) ? 1 : 2;
                    $lockedWorkOrder->phosphating = isset($validated['phosphating']) ? 1 : 2;
                    $lockedWorkOrder->acid_remarks = $validated['acid_remarks'] ?? null;
                    break;

                case 2:
                    $lockedWorkOrder->fs_observed_size  = $validated['fs_observed_size'];
                    $lockedWorkOrder->fs_observed_unit  = $validated['fs_observed_unit'];
                    $lockedWorkOrder->fs_size           = $validated['fs_size'];
                    $lockedWorkOrder->fs_size_unit      = $validated['fs_size_unit'];

                    $lockedWorkOrder->rm_observed_size  = $validated['rm_observed_size'];
                    $lockedWorkOrder->rm_observed_unit  = $validated['rm_observed_unit'];
                    $lockedWorkOrder->rm_size           = $validated['rm_size'];
                    $lockedWorkOrder->rm_size_unit      = $validated['rm_size_unit'];

                    $bundleUnit = $this->bundleUnitLabel($lockedWorkOrder->fs_bundle_unit);
                    $bundleWeight = (float) $lockedWorkOrder->fs_bundle_weight;
                    if ($bundleWeight <= 0 || $bundleUnit === null) {
                        throw ValidationException::withMessages([
                            'fs_bundle_weight' => 'A positive bundle weight and a valid bundle unit are required.',
                        ]);
                    }
                    $bundleWeightKg = $this->truncateToThreeDecimals($bundleWeight * ($bundleUnit === 'KG' ? 1 : 1000));
                    $initialWeightKg = $this->truncateToThreeDecimals((float) $lockedWorkOrder->material_send_for_work * 1000);
                    $previousScrapKg = $this->truncateToThreeDecimals(
                        (float) WorkOrderLoss::query()
                            ->where('work_order_id', $lockedWorkOrder->id)
                            ->sum('loss_weight')
                    );
                    $availableWeightKg = $this->truncateToThreeDecimals($initialWeightKg - $previousScrapKg);

                    if ($bundleWeightKg <= 0 || $availableWeightKg <= 0) {
                        throw ValidationException::withMessages([
                            'fs_bundle_weight' => 'A positive quantity of raw material must be available for bundling.',
                        ]);
                    }

                    $maxFullBundleCount = (int) floor(($availableWeightKg + 0.000000001) / $bundleWeightKg);
                    $requestedFullBundleCount = (int) $validated['final_bundle_count'];
                    $requestedMiscKg = max(0, $this->truncateToThreeDecimals((float) ($request->input('misc') ?? 0)));
                    $outputWeightKg = $requestedFullBundleCount < $maxFullBundleCount
                        ? min($requestedFullBundleCount * $bundleWeightKg, $availableWeightKg)
                        : $availableWeightKg;
                    $finishedWeightKg = max(0, $this->truncateToThreeDecimals($outputWeightKg - $requestedMiscKg));
                    $fullBundleCount = (int) floor(($finishedWeightKg + 0.000000001) / $bundleWeightKg);
                    $looseWeightKg = $this->truncateToThreeDecimals($finishedWeightKg - ($fullBundleCount * $bundleWeightKg));
                    $miscScrapKg = $this->truncateToThreeDecimals($availableWeightKg - $finishedWeightKg);

                    $lockedWorkOrder->fs_bundle_unit = $bundleUnit;
                    $lockedWorkOrder->total_full_bundle_count = $fullBundleCount;
                    $lockedWorkOrder->lose_bundle_count = $looseWeightKg > 0 ? 1 : 0;
                    $lockedWorkOrder->lose_bundle_weight = $bundleUnit === 'KG'
                        ? $looseWeightKg
                        : $this->truncateToThreeDecimals($looseWeightKg / 1000);

                    if ($miscScrapKg > 0) {
                        $request->merge([
                            'processtype' => 'misc',
                            'workStatus' => 'operation2',
                            'product_type' => 'hbwire',
                            'misc' => $miscScrapKg,
                            'finish_qty' => $finishedWeightKg,
                        ]);
                        calculateProductionScrap($request, $lockedWorkOrder);
                    }
                    break;

                case 3:
                    $lockedWorkOrder->batch_no = $validated['batch_no'];
                    $lockedWorkOrder->hardness = $validated['hardness'] ?? $saleOrderItem->hardness;
                    $lockedWorkOrder->hardness_unit = $validated['hardness_unit'] ?? $saleOrderItem->hardness_unit;
                    $lockedWorkOrder->hardness_observed = $validated['hardness_observed'];
                    $lockedWorkOrder->hardness_observed_unit = $validated['hardness_observed_unit'];
                    break;

                case 4:
                    $lockedWorkOrder->second_acid_pickling = isset($validated['second_acid_pickling']) ? 1 : 2;
                    $lockedWorkOrder->second_phosphating = isset($validated['second_phosphating']) ? 1 : 2;
                    // $lockedWorkOrder->second_batch_no = $validated['batch_no_old'] ?? null;
                    $lockedWorkOrder->second_acid_remarks = $validated['second_acid_remarks'] ?? null;
                    break;

                case 5:
                    $lockedWorkOrder->final_fs_observed_size = $validated['final_observed_size'];
                    $lockedWorkOrder->final_fs_observed_unit = $validated['final_observed_unit'];
                    $this->calculateBundles($lockedWorkOrder);

                    $bundleUnit          = $this->bundleUnitLabel($lockedWorkOrder->fs_bundle_unit);
                    $bundleWeight        = (float) $lockedWorkOrder->fs_bundle_weight;
                    $bundleWeightKg      = $this->truncateToThreeDecimals($bundleWeight * ($bundleUnit === 'KG' ? 1 : 1000));

                    $bundleTotalWeightKg = $this->truncateToThreeDecimals(
                        ((int) $lockedWorkOrder->total_full_bundle_count * $bundleWeightKg)
                        + ((float) $lockedWorkOrder->lose_bundle_weight * ($bundleUnit === 'KG' ? 1 : 1000))
                    );

                    $scrapAdjustmentKg = 0.0;
                    if (isset($validated['manage_misc_scrap'])) {
                        $recoverableLosses = WorkOrderLoss::query()
                            ->where('sale_order_item_id', $lockedWorkOrder->sale_order_item_id)
                            ->where('scrap_type', 1)
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get();
                        $recordedScrapKg = $this->truncateToThreeDecimals($recoverableLosses->sum(
                            fn (WorkOrderLoss $loss) => max(
                                0,(float) $loss->loss_weight - (float) ($loss->adjustable_material ?? 0)
                            )
                        ));

                        $requestedScrapKg = $this->truncateToThreeDecimals((float) $validated['manage_misc_scrap']);
                        $remainingAdjustmentKg = max(0, $this->truncateToThreeDecimals($recordedScrapKg - $requestedScrapKg));

                        foreach ($recoverableLosses as $recoverableLoss) {
                            if ($remainingAdjustmentKg <= 0) {
                                break;
                            }

                            $previousAdjustmentKg = $this->truncateToThreeDecimals((float) ($recoverableLoss->adjustable_material ?? 0));
                            $adjustableLossKg = max(0, $this->truncateToThreeDecimals((float) $recoverableLoss->loss_weight - $previousAdjustmentKg));
                            $adjustmentKg = min($remainingAdjustmentKg, $adjustableLossKg);

                            if ($adjustmentKg <= 0) {
                                continue;
                            }

                            $recoverableLoss->adjustable_material = $this->truncateToThreeDecimals($previousAdjustmentKg + $adjustmentKg);
                            $recoverableLoss->weight_after_adjustable_material = $this->truncateToThreeDecimals(
                                (float) ($recoverableLoss->weight_after_adjustable_material ?? $recoverableLoss->weight_after_loss ?? 0) + $adjustmentKg
                            );
                            $recoverableLoss->save();

                            $scrapAdjustmentKg = $this->truncateToThreeDecimals($scrapAdjustmentKg + $adjustmentKg);
                            $remainingAdjustmentKg = $this->truncateToThreeDecimals($remainingAdjustmentKg - $adjustmentKg);
                        }
                    }

                    $miscBundleWeightKg = max(0, $this->truncateToThreeDecimals((float) ($validated['misc_bundle_weight'] ?? 0)));
                    $updatedBundleWeightKg = max(
                        0,
                        $this->truncateToThreeDecimals($bundleTotalWeightKg + $scrapAdjustmentKg - $miscBundleWeightKg)
                    );
                    $fullBundleCount = (int) floor(($updatedBundleWeightKg + 0.000000001) / $bundleWeightKg);
                    $looseBundleWeightKg = $this->truncateToThreeDecimals(
                        $updatedBundleWeightKg - ($fullBundleCount * $bundleWeightKg)
                    );

                    $lockedWorkOrder->total_full_bundle_count = $fullBundleCount;
                    $lockedWorkOrder->lose_bundle_count = $looseBundleWeightKg > 0 ? 1 : 0;
                    $lockedWorkOrder->lose_bundle_weight = $bundleUnit === 'KG'
                        ? $looseBundleWeightKg
                        : $this->truncateToThreeDecimals($looseBundleWeightKg / 1000);

                    if ($miscBundleWeightKg > 0) {
                        $request->merge([
                            'processtype' => 'misc',
                            'workStatus' => 'operation5',
                            'product_type' => 'hhbwire',
                            'misc' => $miscBundleWeightKg,
                        ]);
                    }
                    break;
            }

            calculateProductionScrap($request, $lockedWorkOrder);

            $lockedWorkOrder->status = $operation === $finalOperation ? 'completed' : 'under_process';
            $lockedWorkOrder->current_operation = $operation + 1;
            $lockedWorkOrder->save();
        });
    }

    private function annealingBrightBarProduction(Request $request, WorkOrderProcess $workOrder, int $operation): void
    {
        // pr($request->toArray()); die;
        $finalOperation = 7;
        abort_unless($operation >= 1 && $operation <= $finalOperation, 404);

        // Validation (readonly SO values request se nahi liye jaate)
        $validated = match ($operation) {
            1 => $request->validate([
                'hardness' => 'required',
                'hardness_unit' => ['required', Rule::in(['BHN', 'HRC'])],
                'hardness_observed' => 'required',
                'hardness_observed_unit' => ['required', Rule::in(['BHN', 'HRC'])],
            ]),
            2 => $request->validate([
                'surface_process' => ['required', Rule::in(['shot_blasting', 'acid_pickling'])],
            ]),
            3 => $request->validate([
                'pointing' => ['required', 'integer', Rule::in([1, 2])],
            ]),
            4 => $request->validate([
                'fs_size' => 'required',
                'fs_size_unit' => ['required', Rule::in(['MM', 'THOU'])],
                'fs_observed_size' => 'required',
                'fs_observed_unit' => ['required', Rule::in(['MM', 'THOU'])],
            ]),
            5 => $request->validate([
                'point_discard' => ['required', 'integer', Rule::in([1, 2])],
            ]),
            6 => $request->validate([
                'straightening' => ['required', 'integer', Rule::in([1, 2])],
            ]),
            7 => $request->validate([
                // 'final_observed_size' => 'required',
                // 'final_observed_unit' => ['required', Rule::in(['MM', 'THOU'])],
                'recoverable_scrap' => ['nullable', 'numeric', 'min:0', 'decimal:0,4'],
                'finished_material' => ['nullable', 'numeric', 'min:0', 'decimal:0,4'],
                'reco_scrap' => ['nullable', 'numeric', 'min:0', 'decimal:0,4'],
            ]),
        };

        DB::transaction(function () use ($request, $workOrder, $operation, $validated, $finalOperation) {
            $lockedWorkOrder = $this->lockWorkOrderAtOperation($workOrder, $operation);

            // Operation pehle hi complete ho chuka hai (double submit / refresh).
            if ($lockedWorkOrder === null) {
                return;
            }

            // Save (yes = 1, no = 2)
            switch ($operation) {
                case 1:
                    $lockedWorkOrder->hardness = $validated['hardness'];
                    $lockedWorkOrder->hardness_unit = $validated['hardness_unit'];
                    $lockedWorkOrder->hardness_observed = $validated['hardness_observed'];
                    $lockedWorkOrder->hardness_observed_unit = $validated['hardness_observed_unit'];
                    break;

                case 2:
                    $lockedWorkOrder->shot_blasting = $validated['surface_process'] === 'shot_blasting' ? 1 : 2;
                    $lockedWorkOrder->acid_pickling = $validated['surface_process'] === 'acid_pickling' ? 1 : 2;
                    break;

                case 3:
                    $lockedWorkOrder->pointing = (int) $validated['pointing'];
                    break;

                case 4:
                    $lockedWorkOrder->fs_size = $validated['fs_size'];
                    $lockedWorkOrder->fs_size_unit = $validated['fs_size_unit'];
                    $lockedWorkOrder->fs_observed_size = $validated['fs_observed_size'];
                    $lockedWorkOrder->fs_observed_unit = $validated['fs_observed_unit'];
                    break;

                case 5:
                    $lockedWorkOrder->point_discard = (int) $validated['point_discard'];
                    break;

                case 6:
                    $lockedWorkOrder->straightening = (int) $validated['straightening'];
                    break;

                case 7:
                    // $lockedWorkOrder->final_observed_size = $validated['final_observed_size'];
                    // $lockedWorkOrder->final_observed_unit = $validated['final_observed_unit'];
                    // $lockedWorkOrder->pcs_per_bundle = (int) $validated['pcs_per_bundle'];

                    $request->merge([
                        'processtype' => 'bendsawcut',
                        'workStatus' => 'operation7',
                        'product_type' => 'annealed_bright_bar',
                        'recoverable_scrap' => $validated['recoverable_scrap'] ?? 0,
                        'finished_material' => $validated['finished_material'] ?? 0,
                    ]);
                    calculateProductionScrap($request, $lockedWorkOrder);

                    $enteredRecoverableScrapKg = $this->truncateToThreeDecimals(
                        (float) ($request->input('recoverable_scrap', $request->input('reco_scrap', 0)) ?? 0)
                    );
                    $dbRecoverableScrapKg = $this->truncateToThreeDecimals(
                        (float) WorkOrderLoss::query()
                            ->join('work_orders_and_process as wop', 'wop.id', '=', 'work_order_loss.work_order_id')
                            ->where('wop.sale_order_id', $lockedWorkOrder->sale_order_id)
                            ->where('work_order_loss.scrap_type', 1)
                            ->sum(DB::raw('COALESCE(work_order_loss.loss_weight, 0)'))
                    );

                    if ($enteredRecoverableScrapKg > $dbRecoverableScrapKg) {
                        $additionalScrapKg = $this->truncateToThreeDecimals(
                            $enteredRecoverableScrapKg - $dbRecoverableScrapKg
                        );
                        $request->merge([
                            'processtype' => 'misc',
                            'workStatus' => 'operation7',
                            'product_type' => 'brightbar',
                            'misc' => $additionalScrapKg,
                            'finish_qty' => max(0, $this->truncateToThreeDecimals((float) ($request->input('finished_material') ?? 0))),
                        ]);
                        calculateProductionScrap($request, $lockedWorkOrder);
                    } elseif ($enteredRecoverableScrapKg < $dbRecoverableScrapKg) {
                        $remainingAdjustmentKg = $this->truncateToThreeDecimals(
                            $dbRecoverableScrapKg - $enteredRecoverableScrapKg
                        );
                        $recoverableLosses = WorkOrderLoss::query()
                            ->join('work_orders_and_process as wop', 'wop.id', '=', 'work_order_loss.work_order_id')
                            ->where('wop.sale_order_id', $lockedWorkOrder->sale_order_id)
                            ->where('work_order_loss.scrap_type', 1)
                            ->orderBy('work_order_loss.id')
                            ->lockForUpdate()
                            ->get();

                        foreach ($recoverableLosses as $recoverableLoss) {
                            if ($remainingAdjustmentKg <= 0) {
                                break;
                            }

                            $previousAdjustmentKg = $this->truncateToThreeDecimals((float) ($recoverableLoss->adjustable_material ?? 0));
                            $adjustableLossKg = max(0, $this->truncateToThreeDecimals((float) $recoverableLoss->loss_weight - $previousAdjustmentKg));
                            $adjustmentKg = min($remainingAdjustmentKg, $adjustableLossKg);

                            if ($adjustmentKg <= 0) {
                                continue;
                            }

                            $recoverableLoss->adjustable_material = $this->truncateToThreeDecimals($previousAdjustmentKg + $adjustmentKg);
                            $recoverableLoss->weight_after_adjustable_material = $this->truncateToThreeDecimals(
                                (float) ($recoverableLoss->weight_after_adjustable_material ?? $recoverableLoss->weight_after_loss ?? 0) + $adjustmentKg
                            );
                            $recoverableLoss->save();

                            $remainingAdjustmentKg = $this->truncateToThreeDecimals($remainingAdjustmentKg - $adjustmentKg);
                        }
                    }

                    $finalFinishedMaterialKg = $this->truncateToThreeDecimals(
                        (float) ($validated['finished_material'] ?? 0)
                    );
                    $this->calculateBundles($lockedWorkOrder, $finalFinishedMaterialKg);
                    $bundleUnit = $this->bundleUnitLabel($lockedWorkOrder->fs_bundle_unit);
                    if ($bundleUnit === 'Tons') {
                        $lockedWorkOrder->lose_bundle_weight = $this->truncateToThreeDecimals(
                            (float) $lockedWorkOrder->lose_bundle_weight * 1000
                        );
                    }
                    break;
            }

            if ($operation !== 7) {
                $scrapProcess = match ($operation) {
                    2 => 'shotblastingAcidPickling',
                    3 => 'pointing',
                    5 => 'pointing_discard',
                    default => null,
                };
                if ($scrapProcess !== null) {
                    $request->merge([
                        'processtype' => $scrapProcess,
                        'workStatus' => 'operation' . $operation,
                        'product_type' => 'annealed_bright_bar',
                    ]);
                }

                calculateProductionScrap($request, $lockedWorkOrder);
            }

            $lockedWorkOrder->status = $operation === $finalOperation ? 'completed' : 'under_process';
            $lockedWorkOrder->current_operation = $operation + 1;
            $lockedWorkOrder->save();
        });
    }

    /**
     * Bolt Rod (product_type = 5): operations 1 to 8.
     *  1 Shot Blasting / Acid Pickling
     *  2 Pointing
     *  3 Drawing
     *  4 Press Cutting / Bend Saw Cutting (scrap + finish qty)
     *  5 Marking
     *  6 Threading
     *  7 Auto Black
     *  8 Packing (final)
     */
    private function boldRoadProduction(Request $request, WorkOrderProcess $workOrder, int $operation): void
    {
        $finalOperation = 8;
        abort_unless($operation >= 1 && $operation <= $finalOperation, 404);
        // pr($request->toArray()); die;
        // Validation (readonly / carry-forward values request se nahi liye jaate)
        $validated = match ($operation) {
            1 => $request->validate([
                'surface_process' => ['required', Rule::in(['shot_blasting', 'acid_pickling'])],
            ]),
            2 => $request->validate([
                'pointing' => ['required', 'integer', Rule::in([1, 2])],
            ]),
            3 => $request->validate([
                'fs_observed_size' => ['required', 'string', 'max:20'],
                'fs_observed_unit' => ['required', Rule::in(['MM', 'THOU'])],
            ]),
            4 => $request->validate([
                'cutting_type' => ['required', Rule::in(['press_cutting', 'bend_saw_cutting'])],
                'per_pcs_weight' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
                'finished_pcs' => ['required', 'integer', 'min:1'],
                'recoverable_scrap' => ['required', 'numeric', 'min:0', 'decimal:0,4'],
                'finish_qty' => ['nullable', 'numeric', 'min:0', 'decimal:0,4'],
            ]),
            5 => $request->validate([
                'rejected_pcs' => ['required', 'integer', 'min:0'],
            ]),
            6 => [], // Finish / Rejected pichle operation se aate hain
            7 => $request->validate([
                /* 'auto_black_finish' => ['required', 'integer', 'min:0'],
                'auto_black_rejected' => ['required', 'integer', 'min:0'],
                'weight_per_pcs' => ['required', 'numeric', 'gt:0', 'decimal:0,3'], */
            ]),
            8 => $request->validate([
                'no_of_boxes' => ['required', 'integer', 'min:1'],
                'pcs_per_box' => ['required', 'integer', 'min:1'],
                'loose_handling' => ['nullable', Rule::in(['adjust_last_box', 'extra_box'])],
            ])
        };

        DB::transaction(function () use ($request, $workOrder, $operation, $validated, $finalOperation) {
            $lockedWorkOrder = $this->lockWorkOrderAtOperation($workOrder, $operation);

            // Operation pehle hi complete ho chuka hai (double submit / refresh).
            if ($lockedWorkOrder === null) {
                return;
            }

            // Save
            switch ($operation) {
                case 1:
                    $lockedWorkOrder->shot_blasting = $validated['surface_process'] === 'shot_blasting' ? 1 : 2;
                    $lockedWorkOrder->acid_pickling = $validated['surface_process'] === 'acid_pickling' ? 1 : 2;
                    break;

                case 2:
                    $lockedWorkOrder->pointing = (int) $validated['pointing'];
                    break;

                case 3:
                    // Required size (fs_size) work order banate waqt hi save hota hai, request se nahi liya.
                    $lockedWorkOrder->fs_observed_size = $validated['fs_observed_size'];
                    $lockedWorkOrder->fs_observed_unit = $validated['fs_observed_unit'];
                    break;

                case 4:
                    $enteredRecoverableKg = $this->truncateToThreeDecimals((float) $validated['recoverable_scrap']);
                    $finishedKg = $this->truncateToThreeDecimals((float) ($validated['finish_qty'] ?? 0));

                    $lockedWorkOrder->cutting_type = $validated['cutting_type'];
                    $lockedWorkOrder->per_pcs_weight = $validated['per_pcs_weight'];
                    $lockedWorkOrder->finished_pcs = (int) $validated['finished_pcs'];
                    $lockedWorkOrder->finished_pcs_weight = $validated['per_pcs_weight'] * (int) $validated['finished_pcs'];

                    // pr($lockedWorkOrder); die;
                    $request->merge([
                        'workStatus' => 'operation4',
                        'product_type' => 'bolt_rod',
                        'recoverable_scrap' => $enteredRecoverableKg,
                        'finished_material' => $finishedKg,
                    ]);
                    // D: is operation se pehle ka recoverable scrap, B: Bend Saw ka scrap
                    $dbRecoverableBeforeKg = $this->truncateToThreeDecimals((float) WorkOrderLoss::query()
                                            ->where('sale_order_item_id', $lockedWorkOrder->sale_order_item_id)
                                            ->where('scrap_type', 1)
                                            ->sum('loss_weight'));
                    $bendSawScrapKg = $this->truncateToThreeDecimals(
                        ((float) $lockedWorkOrder->material_send_for_work * 1000) * 0.75 / 100
                    );

                    // Bend Saw ki entry sirf tab, jab recoverable scrap D + B se kam nahi kiya gaya.
                    $recordBendSaw = $validated['cutting_type'] === 'bend_saw_cutting'
                        && $enteredRecoverableKg >= $this->truncateToThreeDecimals($dbRecoverableBeforeKg + $bendSawScrapKg);

                    if ($recordBendSaw) {
                        $request->merge(['processtype' => 'bendsawcut']);
                        calculateProductionScrap($request, $lockedWorkOrder);
                    }

                    // Baaki farak: R > D (ab tak ka) -> naya scrap record, R < D -> purana scrap adjust.
                    $this->reconcileRecoverableScrap($request, $lockedWorkOrder, $enteredRecoverableKg, $finishedKg, 'operation4');

                    // Is operation ne jitna naya recoverable scrap jodha, wahi scrap_weight mein (sirf dikhane ke liye).
                    // $this->reconcileRecoverableScrap($request, $lockedWorkOrder, $enteredRecoverableKg, $finishedKg, 'operation4');
                    break;

                case 5:
                    $finishedPcs = (int) $lockedWorkOrder->finished_pcs;
                    $rejectedPcs = (int) $validated['rejected_pcs'];

                    if ($rejectedPcs > $finishedPcs) {
                        throw ValidationException::withMessages([
                            'rejected_pcs' => 'Rejected pieces cannot exceed the finished pieces.',
                        ]);
                    }

                    $lockedWorkOrder->rejected_pcs = $rejectedPcs;

                    // Rejected pieces ka weight = rejected pcs x per pcs weight -> misc scrap
                    $perPcsWeightKg = (float) $lockedWorkOrder->per_pcs_weight;
                    $rejectedWeightKg = $this->truncateToThreeDecimals($rejectedPcs * $perPcsWeightKg);
                    $lockedWorkOrder->rejected_pcs_weight = $rejectedWeightKg;

                    if ($rejectedWeightKg > 0) {
                        $goodWeightKg = $this->truncateToThreeDecimals(($finishedPcs - $rejectedPcs) * $perPcsWeightKg);

                        $request->merge([
                            'processtype' => 'misc',
                            'workStatus' => 'operation5',
                            'product_type' => 'bolt_rod',
                            'misc' => $rejectedWeightKg,
                            'finish_qty' => $goodWeightKg,
                        ]);
                        calculateProductionScrap($request, $lockedWorkOrder);

                        $scrapHandled = true;
                    }
                    break;

                case 6:
                    // Pichle operations se carry-forward (blade mein readonly).
                   /*  $lockedWorkOrder->threading_finish = (int) $lockedWorkOrder->finished_pcs;
                    $lockedWorkOrder->threading_rejected = (int) $lockedWorkOrder->rejected_pcs; */
                    break;

                case 7:
                    /* $available = (int) $lockedWorkOrder->threading_finish;
                    $finishPcs = (int) $validated['auto_black_finish'];
                    $rejectedPcs = (int) $validated['auto_black_rejected'];

                    if ($finishPcs > $available || $rejectedPcs > $available) {
                        throw ValidationException::withMessages([
                            'auto_black_finish' => 'Finish or rejected pieces cannot exceed the pieces received from threading.',
                        ]);
                    }

                    $lockedWorkOrder->auto_black_finish = $finishPcs;
                    $lockedWorkOrder->auto_black_rejected = $rejectedPcs;
                    $lockedWorkOrder->weight_per_pcs = $validated['weight_per_pcs']; */
                    break;

                case 8:
                    // Packing ke liye available pcs = Auto Black (operation 7) ke finish pcs
                    $availablePcs = (int) $lockedWorkOrder->finished_pcs - (int) $lockedWorkOrder->rejected_pcs;

                    if ($availablePcs <= 0) {
                        throw ValidationException::withMessages([
                            'no_of_boxes' => 'No finished pieces are available for packing.',
                        ]);
                    }

                    $boxes = (int) $validated['no_of_boxes'];
                    $perBox = (int) $validated['pcs_per_box'];
                    $packedPcs = $boxes * $perBox;

                    if ($packedPcs > $availablePcs) {
                        throw ValidationException::withMessages([
                            'no_of_boxes' => "Boxes x pcs per box ({$packedPcs}) cannot exceed the finished pieces ({$availablePcs}).",
                        ]);
                    }

                    $loosePcs = $availablePcs - $packedPcs;
                    $handling = $validated['loose_handling'] ?? null;

                    if ($loosePcs > 0 && $handling === null) {
                        throw ValidationException::withMessages([
                            'loose_handling' => "Choose how to pack the remaining {$loosePcs} pcs (adjust in last box or pack in an extra box).",
                        ]);
                    }

                    $lockedWorkOrder->no_of_boxes = $boxes;
                    $lockedWorkOrder->pcs_per_box = $perBox;
                    $lockedWorkOrder->loss_box_pcs = $loosePcs;
                    $lockedWorkOrder->loss_box_count = ($loosePcs > 0 && $handling === 'extra_box') ? 1 : 0;
                    // pr($lockedWorkOrder->toArray()); die;
                    break;
            }

            // Operation 4 apna scrap upar hi handle kar chuka hai.
            if ($operation !== 4) {
                $scrapProcess = match ($operation) {
                    1 => 'shotblastingAcidPickling',
                    2 => 'pointing',
                    default => null,
                };

                if ($scrapProcess !== null) {
                    $request->merge([
                        'processtype' => $scrapProcess,
                        'workStatus' => 'operation' . $operation,
                        'product_type' => 'bolt_rod',
                    ]);
                }

                calculateProductionScrap($request, $lockedWorkOrder);
            }

            $lockedWorkOrder->status = $operation === $finalOperation ? 'completed' : 'under_process';
            $lockedWorkOrder->current_operation = $operation + 1;
            $lockedWorkOrder->save();
        });
    }

    /**
     * Entered recoverable scrap ko DB ke recoverable scrap se match karta hai.
     *  - Entered zyada  -> farak ko misc scrap ki tarah record karta hai.
     *  - Entered kam    -> farak ko purane recoverable losses mein adjustable material bana deta hai.
     *
     * Join nahi hai, isliye save() hamesha sahi row par hota hai.
     */
    private function reconcileRecoverableScrap(Request $request, WorkOrderProcess $workOrder, float $enteredKg, float $finishedKg, string $workStatus): void {
        $recoverableLosses = fn () => WorkOrderLoss::query()
            ->where('sale_order_item_id', $workOrder->sale_order_item_id)
            ->where('scrap_type', 1);

        $dbRecoverableKg = $this->truncateToThreeDecimals((float) $recoverableLosses()->sum('loss_weight'));

        if ($enteredKg > $dbRecoverableKg) {
            $request->merge([
                'processtype' => 'misc',
                'workStatus' => $workStatus,
                'product_type' => 'bolt_rod',
                'misc' => $this->truncateToThreeDecimals($enteredKg - $dbRecoverableKg),
                'finish_qty' => max(0, $finishedKg),
            ]);
            calculateProductionScrap($request, $workOrder);

            return;
        }

        if ($enteredKg < $dbRecoverableKg) {
            $remainingKg = $this->truncateToThreeDecimals($dbRecoverableKg - $enteredKg);

            $losses = $recoverableLosses()->orderBy('id')->lockForUpdate()->get();

            foreach ($losses as $loss) {
                if ($remainingKg <= 0) {
                    break;
                }

                $previousKg = $this->truncateToThreeDecimals((float) ($loss->adjustable_material ?? 0));
                $adjustableKg = max(0, $this->truncateToThreeDecimals((float) $loss->loss_weight - $previousKg));
                $adjustmentKg = min($remainingKg, $adjustableKg);

                if ($adjustmentKg <= 0) {
                    continue;
                }

                $loss->adjustable_material = $this->truncateToThreeDecimals($previousKg + $adjustmentKg);
                $loss->weight_after_adjustable_material = $this->truncateToThreeDecimals(
                    (float) ($loss->weight_after_adjustable_material ?? $loss->weight_after_loss ?? 0) + $adjustmentKg
                );
                $loss->save();

                $remainingKg = $this->truncateToThreeDecimals($remainingKg - $adjustmentKg);
            }
        }
    }

    /**
     * Transaction ke andar work order lock karta hai.
     * - Operation pehle ho chuka ho -> null return karta hai.
     * - Pichla operation baaki ho -> ValidationException.
     */
    private function lockWorkOrderAtOperation(WorkOrderProcess $workOrder, int $operation): ?WorkOrderProcess
    {
        $lockedWorkOrder = WorkOrderProcess::query()
            ->whereKey($workOrder->id)
            ->lockForUpdate()
            ->firstOrFail();

        // Loaded relations calculateProductionScrap() jaise helpers ke liye available rahein.
        $lockedWorkOrder->setRelations($workOrder->getRelations());

        $currentOperation = (int) ($lockedWorkOrder->current_operation ?: 1);

        if ($currentOperation > $operation) {
            return null;
        }

        if ($currentOperation < $operation) {
            throw ValidationException::withMessages([
                'operation' => 'Complete the previous operation before continuing.',
            ]);
        }

        return $lockedWorkOrder;
    }

    /**
     * Full aur loose bundles sale-order unit mein calculate karta hai (full bundle round-up nahi hota).
     */
    private function calculateBundles(WorkOrderProcess $workOrder, ?float $materialWeightKg = null): void
    {
        $bundleWeight = (float) $workOrder->fs_bundle_weight;
        if ($bundleWeight <= 0) {
            throw ValidationException::withMessages([
                'fs_bundle_weight' => 'The sale order bundle weight must be greater than zero.',
            ]);
        }

        $unit = $this->bundleUnitLabel($workOrder->fs_bundle_unit);
        if ($unit === null) {
            throw ValidationException::withMessages([
                'fs_bundle_weight' => 'The sale order bundle unit must be KG or Tons.',
            ]);
        }

        $bundleWeightKg = $this->truncateToThreeDecimals($bundleWeight * ($unit === 'KG' ? 1 : 1000));
        $materialWeightKg = $this->truncateToThreeDecimals(
            $materialWeightKg ?? ((float) $workOrder->material_send_for_work * 1000)
        );

        if ($bundleWeightKg <= 0 || $materialWeightKg <= 0) {
            throw ValidationException::withMessages([
                'fs_bundle_weight' => 'A positive material quantity and bundle weight are required.',
            ]);
        }

        $fullBundleCount = (int) floor(($materialWeightKg + 0.000000001) / $bundleWeightKg);
        $remainingWeightKg = $this->truncateToThreeDecimals($materialWeightKg - ($fullBundleCount * $bundleWeightKg));

        $workOrder->fs_bundle_unit = $unit;
        $workOrder->total_full_bundle_count = $fullBundleCount;
        $workOrder->lose_bundle_weight = $unit === 'KG'
            ? $remainingWeightKg
            : $this->truncateToThreeDecimals($remainingWeightKg / 1000);
        $workOrder->lose_bundle_count = $remainingWeightKg > 0 ? 1 : 0;
    }

    private function truncateToThreeDecimals(float $value): float
    {
        $number = strtolower((string) $value);
        $negative = str_starts_with($number, '-');
        $number = ltrim($number, '+-');
        [$significand, $exponent] = array_pad(explode('e', $number, 2), 2, '0');
        [$integer, $fraction] = array_pad(explode('.', $significand, 2), 2, '');

        $digits = $integer . $fraction;
        $decimalPosition = strlen($integer) + (int) $exponent;

        if ($decimalPosition <= 0) {
            $integer = '0';
            $fraction = str_repeat('0', -$decimalPosition) . $digits;
        } elseif ($decimalPosition >= strlen($digits)) {
            $integer = $digits . str_repeat('0', $decimalPosition - strlen($digits));
            $fraction = '';
        } else {
            $integer = substr($digits, 0, $decimalPosition);
            $fraction = substr($digits, $decimalPosition);
        }

        $truncated = $integer . ($fraction === '' ? '' : '.' . substr($fraction, 0, 3));

        return (float) ($negative ? '-' . $truncated : $truncated);
    }

    private function bundleUnitLabel($unit): ?string
    {
        return match (mb_strtolower((string) $unit)) {
            (string) SaleOrderItem::BUNDLE_KG, 'kg' => 'KG',
            (string) SaleOrderItem::BUNDLE_TONS, 'ton', 'tons' => 'Tons',
            default => null,
        };
    }

    private function applyInProgressWorkOrderFilter(Builder $query): void
    {
        $query->where(function (Builder $activeQuery) {
            $activeQuery->whereBetween('current_operation', [1, 6])
                ->where(function (Builder $activeStatusQuery) {
                    $activeStatusQuery
                        ->whereNull('status')
                        ->orWhere('status', '!=', 'completed');
                });
        });
    }

    private function addReceivingTotals($saleOrderItems): void
    {
        // No query is needed for an empty listing page.
        if ($saleOrderItems->isEmpty()) {
            return;
        }

        // Aggregate matching received rows by sale order and grade for the listing.
        $totals = PurchaseOrderitemReceiving::query()
            ->join('purchase_order_items as poi', 'poi.id', '=', 'poitem_receiving.purchase_order_item_id')
            ->whereNull('poitem_receiving.deleted_at')
            ->whereIn('poi.ref_saleorder_id', $saleOrderItems->pluck('sale_order_id')->unique())
            ->whereIn('poi.grade_id', $saleOrderItems->pluck('grade_id')->filter()->unique())
            ->whereColumn('poi.grade_id', 'poitem_receiving.grade_id')
            ->select('poi.ref_saleorder_id', 'poi.grade_id')
            ->selectRaw('COUNT(CASE WHEN poitem_receiving.received_qty > 0 THEN 1 END) as received_item_count')
            ->selectRaw('COALESCE(SUM(poitem_receiving.received_qty), 0) as received_qty_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN poitem_receiving.received_qty > COALESCE(poitem_receiving.production_used_qty, 0) THEN poitem_receiving.received_qty - COALESCE(poitem_receiving.production_used_qty, 0) ELSE 0 END), 0) as available_qty_total')
            ->selectRaw('MIN(CASE WHEN poitem_receiving.received_qty > COALESCE(poitem_receiving.production_used_qty, 0) THEN poitem_receiving.id END) as first_available_receiving_id')
            ->groupBy('poi.ref_saleorder_id', 'poi.grade_id')
            ->get()
            ->keyBy(fn ($row) => $row->ref_saleorder_id . ':' . $row->grade_id);

        // Load the first available receiving row to prefill its generated heat and vehicle.
        $firstReceivingIds = $totals->pluck('first_available_receiving_id')->filter()->unique();
        $firstReceivings = PurchaseOrderitemReceiving::query()
            ->whereIn('id', $firstReceivingIds)
            ->get(['id', 'genrated_heat_no', 'vehical_id'])
            ->keyBy('id');

        // Attach receipt totals and product operation values to each sale-order item.
        foreach ($saleOrderItems as $saleOrderItem) {
            $receipt = $totals->get($saleOrderItem->sale_order_id . ':' . $saleOrderItem->grade_id);
            $firstReceiving = $firstReceivings->get($receipt?->first_available_receiving_id);
            $saleOrderItem->setAttribute('received_item_count', (int) ($receipt?->received_item_count ?? 0));
            $saleOrderItem->setAttribute('received_qty_total', (float) ($receipt?->received_qty_total ?? 0));
            $saleOrderItem->setAttribute('available_qty_total', (float) ($receipt?->available_qty_total ?? 0));
            $saleOrderItem->setAttribute('rm_heat_no', $firstReceiving?->genrated_heat_no);
            $saleOrderItem->setAttribute('vehicle_id', $firstReceiving?->vehical_id);
            $saleOrderItem->setAttribute(
                'work_operation',
                self::PRODUCT_TYPE_OPERATIONS[$saleOrderItem->product?->product_type] ?? null
            );
        }
    }

    private function purchaseOrderItemsFor(SaleOrderItem $saleOrderItem, $saleOrderId = null): Builder
    {
        // Return an empty query if the sale item has no persisted order relationship.
        if (!$saleOrderItem->sale_order_id) {
            return PurchaseOrderItem::query()->whereRaw('1 = 0');
        }
        return PurchaseOrderItem::query()
            ->where(function ($query) use ($saleOrderItem, $saleOrderId) {
                if ($saleOrderItem->sale_order_id) {
                    $query->where('ref_saleorder_id', $saleOrderId ?? $saleOrderItem->sale_order_id);
                }
            });
    }

    public function unlinkedListings(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $query = PurchaseOrderItem::query()
            ->with([
                'purchaseOrder.customer',
                'customer',
                'product',
                'grade',
                'size',
                'sizeUnit',
            ])
            ->where(function (Builder $unlinkedQuery) {
                $unlinkedQuery->whereNull('ref_saleorder_id')
                    ->orWhere('ref_saleorder_id', 0);
            });

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search) {
                $searchQuery->where('purchase_order_items.id', 'like', "%{$search}%")
                    ->orWhere('purchase_order_items.purchase_order_id', 'like', "%{$search}%")
                    ->orWhere('purchase_order_items.remarks', 'like', "%{$search}%")
                    ->orWhereHas('purchaseOrder.customer', function (Builder $customerQuery) use ($search) {
                        $customerQuery->where('company_name', 'like', "%{$search}%")
                            ->orWhere('cust_code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('customer', function (Builder $customerQuery) use ($search) {
                        $customerQuery->where('company_name', 'like', "%{$search}%")
                            ->orWhere('cust_code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('product', function (Builder $productQuery) use ($search) {
                        $productQuery->where('product_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('grade', function (Builder $gradeQuery) use ($search) {
                        $gradeQuery->where('grade_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('size', function (Builder $sizeQuery) use ($search) {
                        $sizeQuery->where('size_name', 'like', "%{$search}%");
                    });
            });
        }

        $listing = $query
            ->orderByDesc('purchase_order_items.id')
            ->paginate(10)
            ->withQueryString();

        return view('productions.unlinkedListings.index', compact('listing'));
    }
}
