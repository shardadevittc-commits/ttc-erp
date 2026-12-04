<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\ComplianceInspection;
use App\Models\Customer;
use App\Models\Grade;
use App\Models\Product;
use App\Models\SaleOrder;
use App\Models\SaleOrderItem;
use App\Models\Size;
use App\Models\State;
use App\Models\Branch;
use App\Repositories\SaleOrderRepository;
use App\Services\OrderNotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class SaleOrderController extends Controller
{
    public function __construct(private SaleOrderRepository $saleOrderRepository)
    {
    }

    public function index(Request $request, OrderNotificationService $orderNotifications)
    {
        if (!$request->ajax()) {
            $orderNotifications->markViewed((int) $request->user()->getAuthIdentifier(), 'sale');
        }

        $listing = $this->saleOrderRepository->listing($request);
        // pr($listing->toArray()); die;
        if ($request->ajax()) {
            return response()->json([
                'status' => true,
                'html' => view('admin.saleOrders.listingLoop', compact('listing'))->render(),
                'page' => $listing->currentPage(),
                'counter' => $listing->perPage(),
                'count' => $listing->total(),
                'lastPage' => $listing->lastPage(),
                'pagination' => $listing->links('pagination::bootstrap-5')->toHtml(),
            ]);
        }

        return view('admin.saleOrders.index', compact('listing'));
    }

    public function add(Request $request)
    {
        if ($request->isMethod('post')) {
            $validated = $this->validateSaleOrder($request);
            // pr($validated); die;
            $this->saleOrderRepository->save(
                $this->saleOrderData($validated),
                $validated['items']
            );

            return redirect()->route('saleOrders')->with('success', 'Sale Order added successfully.');
        }

        return view('admin.saleOrders.add', $this->formData());
    }

    public function view(int $id)
    {
        $saleOrder = $this->saleOrderRepository->find($id);
        // pr($saleOrder->customer); die;
        $customer = $saleOrder->customer ?? [];
        return view('admin.saleOrders.view', compact('saleOrder','customer'));
    }

    public function completeItem(int $itemId)
    {
        $item = SaleOrderItem::query()->findOrFail($itemId);

        $updated = SaleOrderItem::query()
            ->whereKey($item->getKey())
            ->where('status', SaleOrderItem::STATUS_PENDING)
            ->update([
                'status' => SaleOrderItem::STATUS_COMPLETED,
                'updated_at' => now(),
            ]);

        if ($updated !== 1) {
            return response()->json([
                'message' => 'This item is no longer available to complete.',
            ], 409);
        }

        return response()->json([
            'message' => 'Sale order item marked as completed.',
            'status' => SaleOrderItem::STATUS_COMPLETED,
        ]);
    }

    public function edit(Request $request, int $id)
    {
        $saleOrder = $this->saleOrderRepository->find($id);

        if ($request->isMethod('post')) {
            $validated = $this->validateSaleOrder($request);
            $this->saleOrderRepository->save(
                $this->saleOrderData($validated),
                $validated['items'],
                $saleOrder
            );

            return redirect()->route('saleOrders')->with('success', 'Sale Order updated successfully.');
        }

        return view('admin.saleOrders.edit', array_merge(
            $this->formData(),
            compact('saleOrder')
        ));
    }

    public function destroy(int $id)
    {
        $this->saleOrderRepository->find($id)->delete();

        return redirect()->route('saleOrders')->with('success', 'Sale Order deleted successfully.');
    }

    private function validateSaleOrder(Request $request): array
    {
        $productType = $request->input('product_type');
        $typeFields = [
            'brightbar' => ['straightening', 'point_discard'],
            'hb_wire' => ['phosphating'],
            'hhb_wire' => ['straightening', 'hardness', 'hardness_unit'],
            'annealed_bright_bar' => ['hardness', 'hardness_unit'],
            'bold_rods' => ['pcs_length_unit', 'coating'],
        ];
        $requiredFields = $typeFields[$productType] ?? [];

        $validated = $request->validate([
            'product_type' => ['required', 'string', Rule::in(array_keys($typeFields))],
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'payment_term' => ['nullable', 'string'],
            'customer_po_no' => ['nullable', 'string'],
            'order_qty' => ['nullable', 'numeric', 'min:0'],
            'basic_rate' => ['nullable', 'numeric', 'min:0'],
            'dispatch_date' => ['nullable', 'string'],
            'remarks' => ['nullable', 'string'],
            'freight_basis' => ['required', 'integer', Rule::in([SaleOrder::FREIGHT_EX, SaleOrder::FREIGHT_FOR])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'items.*.size_unit' => ['nullable', 'string', 'required_without:items.*.size_id'],
            'items.*.grade_id' => ['required', 'integer', Rule::exists('grade', 'id')->whereNull('deleted_at')],
            'items.*.brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')->whereNull('deleted_at')],
            'items.*.size_id' => ['nullable', 'integer', 'required_without:items.*.size_unit', Rule::exists('sizes', 'id')->whereNull('deleted_at')],
            'items.*.sale_item_prices' => ['required', 'numeric', 'min:0'],
            'items.*.size_extra' => ['nullable', 'numeric', 'min:0'],
            'items.*.item_qty' => ['required', 'numeric', 'min:0'],
            'items.*.qty_type' => ['required', 'integer', Rule::in([1, 2])],
            'items.*.dispatch_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.dispatched_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.pending_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.s_marked_completed' => ['nullable', 'integer', Rule::in([1, 2])],
            'items.*.item_remarks' => ['required', 'string'],
            'items.*.straightening' => [Rule::requiredIf(in_array('straightening', $requiredFields, true)), 'nullable', 'integer', Rule::in([1, 2])],
            'items.*.point_discard' => [Rule::requiredIf(in_array('point_discard', $requiredFields, true)), 'nullable', 'integer', Rule::in([1, 2])],
            'items.*.phosphating' => [Rule::requiredIf(in_array('phosphating', $requiredFields, true)), 'nullable', 'integer', Rule::in([1, 2])],
            'items.*.hardness' => [Rule::requiredIf(in_array('hardness', $requiredFields, true)), 'nullable', 'string'],
            'items.*.hardness_unit' => [Rule::requiredIf(in_array('hardness_unit', $requiredFields, true)), 'nullable', 'string', 'max:20'],
            'items.*.pcs_length_unit' => [Rule::requiredIf(in_array('pcs_length_unit', $requiredFields, true)), 'nullable', 'string', 'max:20'],
            'items.*.coating' => [Rule::requiredIf(in_array('coating', $requiredFields, true)), 'nullable', 'string', Rule::in(['autoblack', 'galvanized'])],
            'items.*.fs_bundle_weight' => ['required', 'numeric', 'min:0'],
            'items.*.fs_bundle_unit' => ['required', 'integer', Rule::in([1, 2])],
        ]);

        $productTypeIds = [
            'brightbar' => 1,
            'hb_wire' => 2,
            'hhb_wire' => 3,
            'annealed_bright_bar' => 4,
            'bold_rods' => 5,
        ];

        foreach ($validated['items'] as $index => $item) {
            $validated['items'][$index]['product_type'] = $productTypeIds[$validated['product_type']];
        }

        return $validated;
    }

    private function saleOrderData(array $validated): array
    {
        return [
            'customer_id' => $validated['customer_id'],
            'payment_term' => $validated['payment_term'] ?? null,
            'customer_po_no' => $validated['customer_po_no'] ?? null,
            'order_qty' => $validated['order_qty'] ?? null,
            'basic_rate' => $validated['basic_rate'] ?? null,
            'dispatch_date' => $validated['dispatch_date'] ?? null,
            'remarks' => $validated['remarks'] ?? null,
            'freight_basis' => $validated['freight_basis'],
            'created_by' => auth()->id(),
        ];
    }

    private function formData(): array
    {
        return [
            'customers' => Customer::query()->where(['buyer'=> 1,'status'=>'1'])->orderBy('company_name')->get(),
            'products' => Product::query()->where(['product_category'=>'finished_material'])->with(['grade', 'size'])->orderBy('product_name')->get(),
            'grades' => Grade::query()->orderBy('grade_name')->get(),
            'brands' => Brand::query()->orderBy('brand_name')->get(),
            'sizes' => Size::query()->orderBy('size_name')->get(),
            'states' => State::query()->orderBy('name')->get(),
        ];
    }

    public function print($id)
    {
        $listing = SaleOrder::with([
            'customer',
            'items.product',
            'items.size',
            'items.grade'
        ])->findOrFail($id);

        $branch = \App\Models\Branch::latest()->first();

        $branchData = [
            'company_name' => $branch->company_name ?? 'Company Name',
            'logo' => ($branch && $branch->logo)
                ? asset('storage/' . $branch->logo)
                : '',
            'gst' => $branch->gst ?? '',
            'pan' => $branch->pan ?? '',
            'address' => $branch->address ?? '',
            'certificate_desc' => $branch->certificate_desc ?? '',
            'email' => $branch->email ?? '',
            'website' => $branch->website ?? '',
            'phone' => $branch->phone ?? '',
        ];

        return view('admin.saleOrders.print', compact(
            'listing',
            'branchData'
        ));
    }

    public function complianceReportListing(Request $request)
    {
        // Main query with all required joins
        $baseQuery = DB::table('work_orders_and_process as wop')
            ->leftJoin('grade as g', 'g.id', '=', 'wop.grade_id')
            ->leftJoin('sizes as s', 's.id', '=', 'wop.size_id')
            ->leftJoin('sale_orders as so', 'so.id', '=', 'wop.sale_order_id')
            ->leftJoin('sale_order_items as soi', 'soi.sale_order_id', '=', 'wop.sale_order_id')
            ->leftJoin('products as p', 'p.id', '=', 'soi.product_id')
            ->leftJoin('customers as c', 'c.id', '=', 'so.customer_id')
            ->select(
                'wop.id',
                'wop.sale_order_id',
                'wop.purchase_order_id',
                'wop.grade_id',
                'wop.size_id',
                'wop.material_send_for_work',
                'wop.heat_no',
                'g.grade_name',
                's.size_name',
                'so.customer_id',
                'soi.status',
                'p.product_name',
                'c.company_name'
            );

        // Total records
        $totalReports = (clone $baseQuery)->count('wop.id');

        // Search filter
        if ($request->filled('search')) {

            $search = $request->search;

            $baseQuery->where(function ($query) use ($search) {

                $query->where('wop.id', 'LIKE', "%{$search}%")
                    ->orWhere('wop.sale_order_id', 'LIKE', "%{$search}%")
                    ->orWhere('wop.purchase_order_id', 'LIKE', "%{$search}%")
                    ->orWhere('wop.heat_no', 'LIKE', "%{$search}%")
                    ->orWhere('wop.material_send_for_work', 'LIKE', "%{$search}%")
                    ->orWhere('g.grade_name', 'LIKE', "%{$search}%")
                    ->orWhere('s.size_name', 'LIKE', "%{$search}%")
                    ->orWhere('c.company_name', 'LIKE', "%{$search}%");

            });
        }

        // Paginated records
        $reports = $baseQuery
            ->orderByDesc('wop.id')
            ->paginate(10)
            ->withQueryString();

        // Dynamic statistics
        $filteredReports = $reports->total();

        $customersCount = DB::table('work_orders_and_process as wop')
            ->leftJoin('sale_orders as so', 'so.id', '=', 'wop.sale_order_id')
            ->whereNotNull('so.customer_id')
            ->distinct()
            ->count('so.customer_id');

        $gradesCount = DB::table('work_orders_and_process')
            ->whereNotNull('grade_id')
            ->distinct()
            ->count('grade_id');
        //echo"<pre>";print_r($reports);die;
        return view('admin.saleOrders.com_listing', compact(
            'reports',
            'totalReports',
            'filteredReports',
            'customersCount',
            'gradesCount'
        ));
    }


    public function viewReport(Request $request, $id)
    {
        $report = DB::table('work_orders_and_process as wop')
            ->leftJoin('grade as g', 'g.id', '=', 'wop.grade_id')
            ->leftJoin('sizes as s', 's.id', '=', 'wop.size_id')
            ->leftJoin('sale_orders as so', 'so.id', '=', 'wop.sale_order_id')
            ->leftJoin('sale_order_items as soi', 'soi.id', '=', 'wop.sale_order_item_id')
            ->leftJoin('customers as c', 'c.id', '=', 'so.customer_id')
            ->where('wop.id', $id)
            ->select(
                'wop.id',
                'wop.sale_order_id',
                'wop.purchase_order_id',
                'wop.sale_order_item_id',
                'wop.po_item_id',
                'wop.grade_id',
                'wop.size_id',
                'wop.material_send_for_work',
                'wop.heat_no',
                'wop.created_at as work_order_date',
                'g.grade_name',
                's.size_name',
                'so.customer_id',
                'so.created_at as sale_order_date',
                'soi.status',
                'c.company_name'
            )
            ->first();

        if (!$report) {
            abort(404, 'Work Order not found');
        }

        $labDetails = DB::table('lab_results')
            ->where('workorder_id', $report->id)
            ->where('purchase_order_item_id', $report->po_item_id)
            ->where('finished_material_weight', $report->material_send_for_work)
            ->select(
                'id',
                'workorder_id',
                'purchase_order_item_id',
                'finished_material_weight',
                'actual_value',
                'final_value',
                'created_at as lab_date'
            )
            ->orderBy('created_at', 'desc')
            ->get();

        // JSON columns ko PHP arrays mein convert karein.
        $labValues = $labDetails->map(function ($lab) {
            foreach (['actual_value', 'final_value'] as $column) {
                if (is_string($lab->{$column})) {
                    $decoded = json_decode($lab->{$column}, true);

                    $lab->{$column} = json_last_error() === JSON_ERROR_NONE
                        && is_array($decoded)
                            ? $decoded
                            : [];
                } elseif (!is_array($lab->{$column})) {
                    $lab->{$column} = [];
                }
            }

            return $lab;
        });

        // Latest lab record report mein use hoga.
        $lab = $labValues->first();

        $inspection = ComplianceInspection::where('workorder_id', $report->id)->first();

        // final_value ko property_key ke hisaab se map karein.
        $finalValueMap = collect($lab->final_value ?? [])
            ->keyBy('property_key');

        $saleOrderItem = SaleOrderItem::find($report->sale_order_item_id);
        $grade = Grade::find($report->grade_id);

        $report->report_date = now();
        $report->production_date = $report->work_order_date;
        $branch = Branch::latest()->first();
        return view(
            'admin.saleOrders.compliance_view',
            compact(
                'report',
                'labDetails',
                'labValues',
                'lab',
                'finalValueMap',
                'saleOrderItem',
                'grade',
                'branch',
                'inspection'
            )
        );
    }

    public function saveVisualInspection(Request $request, int $id)
    {
        return $this->saveComplianceSection($request, $id, 'visual');
    }

    public function savePackagingCompliance(Request $request, int $id)
    {
        return $this->saveComplianceSection($request, $id, 'packaging');
    }

    private function saveComplianceSection(Request $request, int $id, string $section)
    {
        abort_unless(
            DB::table('work_orders_and_process')->where('id', $id)->exists(),
            404,
            'Work Order not found'
        );

        $fieldGroups = [
            'visual' => [
                'rust_free',
                'burr_free',
                'crack_free',
                'smooth_finish',
                'oil_coated',
                'proper_bundling',
            ],
            'packaging' => [
                'bundle_tagging',
                'heat_number_tagging',
                'rust_protection',
                'end_protection',
                'proper_packing',
                'export_packing',
            ],
        ];
        $fields = $fieldGroups[$section];
        $validated = $request->validate(array_fill_keys($fields, 'sometimes|boolean'));

        $inspection = ComplianceInspection::firstOrNew(['workorder_id' => $id]);

        foreach ($fields as $field) {
            $inspection->{$field} = (bool) ($validated[$field] ?? false);
        }

        $inspection->{$section . '_status'} = true;
        $inspection->save();

        $message = $section === 'visual'
            ? 'Visual & Surface Inspection saved successfully.'
            : 'Packaging Compliance saved successfully.';

        return redirect()
            ->route('saleOrders.report.view', $id)
            ->with('success', $message);
    }

    // SIZE WISE LISTING
    /* public function sizeWiseindex(Request $request)
    {
        $listing = $this->saleOrderRepository->listing($request);
        // pr($listing->toArray()); die;
        if ($request->ajax()) {
            return response()->json([
                'status' => true,
                'html' => view('admin.saleOrders.listingLoop', compact('listing'))->render(),
                'page' => $listing->currentPage(),
                'counter' => $listing->perPage(),
                'count' => $listing->total(),
                'lastPage' => $listing->lastPage(),
                'pagination' => $listing->links('pagination::bootstrap-5')->toHtml(),
            ]);
        }

        return view('admin.saleOrders.sizeWiseListing.index', compact('listing'));
    } */

    public function sizeWiseindex(Request $request)
    {
        $listing = SaleOrderItem::query()
            ->with([
                'saleOrder.customer',
                'product',
                'grade',
                'brand',
                'size',
                'createdBy',
            ])

            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;

                $query->where(function ($q) use ($search) {
                    $q->where('item_remarks', 'LIKE', "%{$search}%")
                        ->orWhereHas('product', function ($product) use ($search) {
                            $product->where('name', 'LIKE', "%{$search}%");
                        })
                        ->orWhereHas('saleOrder', function ($order) use ($search) {
                            $order->where('order_no', 'LIKE', "%{$search}%");
                        });
                });
            })
            ->when($request->filled('product_id'), function ($query) use ($request) {
                $query->where('product_id', $request->product_id);
            })
            ->when($request->filled('grade_id'), function ($query) use ($request) {
                $query->where('grade_id', $request->grade_id);
            })
            ->when($request->filled('brand_id'), function ($query) use ($request) {
                $query->where('brand_id', $request->brand_id);
            })
            ->when($request->filled('size_id'), function ($query) use ($request) {
                $query->where('size_id', $request->size_id);
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();
        if ($request->ajax()) {
            return response()->json([
                'status' => true,
                'html' => view('admin.saleOrders.sizeWiseListing.listingLoop', compact('listing'))->render(),
                'page' => $listing->currentPage(),
                'counter' => $listing->perPage(),
                'count' => $listing->total(),
                'lastPage' => $listing->lastPage(),
                'pagination' => $listing->links('pagination::bootstrap-5')->toHtml(),
            ]);
        }
        // Product Listing
        $products = Product::whereIn('id', function ($query) {
            $query->select('product_id')
                ->from('sale_order_items')
                ->whereNotNull('product_id')
                ->whereNull('deleted_at')
                ->distinct();
        })->orderBy('product_name')->get();

        // Grade Listing
        $grades = Grade::whereIn('id', function ($query) {
            $query->select('grade_id')
                ->from('sale_order_items')
                ->whereNotNull('grade_id')
                ->whereNull('deleted_at')
                ->distinct();
        })->orderBy('grade_name')->get();

        // Size Listing
        $sizes = Size::whereIn('id', function ($query) {
            $query->select('size_id')
                ->from('sale_order_items')
                ->whereNotNull('size_id')
                ->whereNull('deleted_at')
                ->distinct();
        })->orderBy('size_name')->get();

        // Customer Listing
        $customers = Customer::whereIn('id', function ($query) {
            $query->select('sale_orders.customer_id')
                ->from('sale_order_items')
                ->join('sale_orders', 'sale_orders.id', '=', 'sale_order_items.sale_order_id')
                ->whereNotNull('sale_orders.customer_id')
                ->whereNull('sale_order_items.deleted_at')
                ->distinct();
        })->orderBy('company_name')->get();
        return view('admin.saleOrders.sizeWiseListing.index', compact(
            'listing',
            'products',
            'grades',
            'sizes',
            'customers'
            ));
    }

    public function pendingOrders(Request $request)
    {
        // Customer dropdown
        $customers = DB::table('customers')
            ->select('id', 'company_name as customer_name')
            ->orderBy('customer_name')
            ->get();

        // Dispatch quantity order-wise
        $dispatchSubQuery = DB::table('dispatch_material')
            ->select(
                'sale_order_id',
                DB::raw('SUM(dispatch_qty) as dispatch_qty'),
                DB::raw('GROUP_CONCAT(DISTINCT dispatch_qty_unit) as dispatch_units')
            )
            ->groupBy('sale_order_id');

        // Main sale order query
        $query = DB::table('sale_orders as so')
            ->leftJoin('customers as c', 'c.id', '=', 'so.customer_id')

            ->leftJoin('sale_order_items as soi', 'soi.sale_order_id', '=', 'so.id')

            ->leftJoin('products as p', 'p.id', '=', 'soi.product_id')

            ->leftJoin('grade as g', 'g.id', '=', 'soi.grade_id')

            ->leftJoin('sizes as s', 's.id', '=', 'soi.size_id')

            ->leftJoinSub($dispatchSubQuery, 'dm', function ($join) {
                $join->on('dm.sale_order_id', '=', 'so.id');
            })

            ->select(
                'so.id as sale_order_id',
                'so.customer_id',
                'so.payment_term',
                'so.customer_po_no',
                'so.order_qty',
                'so.basic_rate',
                'so.created_at',

                'c.company_name as customer_name',

                'soi.id as item_id',
                'soi.product_id',
                'soi.grade_id',
                'soi.size_id',
                'soi.item_qty',
                'soi.qty_type',

                'p.product_name',
                'g.grade_name',
                's.size_name',

                'dm.dispatch_qty',
                'dm.dispatch_units'
            );

        // Customer filter
        if ($request->filled('customer_id')) {
            $query->where('so.customer_id', $request->customer_id);
        }

        // Latest orders first
        $rows = $query
            ->orderBy('so.created_at', 'desc')
            ->get();

        // Group multiple sale order items into one sale order
        $saleOrders = $rows
            ->groupBy('sale_order_id')
            ->map(function ($items) {

                $order = clone $items->first();

                $order->dispatch_qty = (float) ($order->dispatch_qty ?? 0);

                $order->pending_qty = max(
                    0,
                    (float) ($order->order_qty ?? 0) - $order->dispatch_qty
                );

                $order->items = $items
                    ->filter(function ($item) {
                        return !is_null($item->item_id);
                    })
                    ->map(function ($item) {
                        return [
                            'product_name' => $item->product_name,
                            'grade_name'   => $item->grade_name,
                            'size_name'    => $item->size_name,
                            'item_qty'     => $item->item_qty,
                            'qty_type'     => $item->qty_type,
                        ];
                    })
                    ->values();

                return $order;
            })
            ->values();

        // Summary totals
        $totalDealQty = $saleOrders->sum(function ($order) {
            return $order->items->sum('item_qty');
        });

        $totalOrderQty = $saleOrders->sum('order_qty');

        $totalDispatchQty = $saleOrders->sum('dispatch_qty');

        $totalPendingQty = $saleOrders->sum('pending_qty');

        return view(
            'admin.saleOrders.pendingOrders',
            compact(
                'saleOrders',
                'customers',
                'totalDealQty',
                'totalOrderQty',
                'totalDispatchQty',
                'totalPendingQty'
            )
        );
    }

   // Add Voucher Page
    public function vouchers_add(Request $request)
    {
        $parties = DB::table('customers')->where('status', 1)->orderBy('company_name', 'DESC')->get();
        //echo"<pre>";print_r($parties);die;
        return view('admin.saleOrders.vouchers_add', compact('parties'));
    }

    // Save Voucher
    public function vouchers_store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'party_id'     => 'required',
            'voucher_type' => 'required|in:CR,DR',
            'amount'       => 'required|numeric|gt:0',
            'voucher_date' => 'required|date',
            'payment_mode' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {

            DB::beginTransaction();

            // First Insert Data
            $voucherId = DB::table('vouchers')->insertGetId([
                'voucher_no'   => '',
                'party_id'     => $request->party_id,
                'po_id'        => $request->po_id ?: null,
                'so_id'        => $request->so_id ?: null,
                'voucher_type' => $request->voucher_type,
                'amount'       => $request->amount,
                'voucher_date' => $request->voucher_date,
                'narration'    => $request->narration,
                'cheque_no'    => $request->cheque_no,
                'payment_mode' => $request->payment_mode,
                'created_by'   => auth()->id(),
                'created_on'   => now(),
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            // Generate Voucher Number
            $voucherNo = 'VCH-' . str_pad($voucherId, 5, '0', STR_PAD_LEFT);

            // Update Voucher Number
            DB::table('vouchers')
                ->where('id', $voucherId)
                ->update([
                    'voucher_no' => $voucherNo
                ]);

            DB::commit();

            return redirect()->route('vouchers_list')->with('success', 'Voucher Added Successfully!');

        } catch (\Exception $e) {

            DB::rollBack();

            return redirect()->back()->withInput()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function getPartyPos(Request $request)
    {
        $partyId = $request->input('party_id');

        if (!$partyId) {
            return response()->json([
                'status' => false,
                'message' => 'Party ID is required.',
                'data' => []
            ], 400);
        }

        /*
        |--------------------------------------------------------------------------
        | PURCHASE ORDERS
        |--------------------------------------------------------------------------
        */

        $pos = DB::table('purchase_orders as po')
            ->where('po.cust_id', $partyId)
            ->orderBy('po.id', 'desc')
            ->get(['po.id']);

        $purchaseData = [];

        foreach ($pos as $po) {

            $items = DB::table('purchase_order_items')
                ->where('purchase_order_id', $po->id)
                ->get([
                    'purchase_order_id',
                    'rate',
                    'qty'
                ]);

            $totalAmount = 0;
            $qty = 0;

            foreach ($items as $item) {

                $rate = (float) $item->rate;
                $itemQty = (float) $item->qty;

                $totalAmount += ($rate * $itemQty);
                $qty += $itemQty;
            }

            $purchaseData[] = [
                'order_type' => 'PO',
                'po_id'      => $po->id,
                'so_id'      => '',
                'amount'     => round($totalAmount, 2),
                'qty'        => $qty,
                'items'      => $items
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | SALE ORDERS
        |--------------------------------------------------------------------------
        */


        $sos = DB::table('sale_orders as so')
            ->where('so.customer_id', $partyId)
            ->orderBy('so.id', 'desc')
            ->get(['so.id']);

        $saleData = [];

        foreach ($sos as $so) {

            $items = DB::table('sale_order_items')
                ->where('sale_order_id', $so->id)
                ->get([
                    'sale_order_id',
                    'sale_item_prices',
                    'item_qty'
                ]);

            // Total Quantity
            $totalQty = $items->sum('item_qty');

            // Total Amount = Price * Quantity
            $totalAmount = $items->sum(function ($item) {
                return (float) $item->sale_item_prices * (float) $item->item_qty;
            });

            $saleData[] = [
                'order_type' => 'SO',
                'po_id'      => '',
                'so_id'      => $so->id,
                'amount'     => $totalAmount,
                'qty'        => $totalQty,
                'items'      => $items
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | COMBINE PO + SO
        |--------------------------------------------------------------------------
        */

        $allOrders = array_merge($purchaseData, $saleData);

        $finalData = [];

        foreach ($allOrders as $order) {

            $orderNo = $order['order_type'] == 'PO'
                ? 'PO-' . $order['po_id']
                : 'SO-' . $order['so_id'];

            $finalData[] = [
                'label' => $orderNo .
                    ' | Amount: ₹ ' .
                    number_format($order['amount'], 2),

                'order_type' => $order['order_type'],
                'po_id' => $order['po_id'],
                'so_id' => $order['so_id'],
                'amount' => $order['amount'],

                'suggested_type' => $order['order_type'] == 'SO'
                    ? 'CR'
                    : 'DR',

                'is_paid' => false,
                'total_bill' => $order['amount'],
                'already_paid' => 0,
                'pending_amount' => $order['amount'],

                'items' => $order['items']
            ];
        }
        //echo"<pre>";print_r($finalData);die;
        return response()->json([
            'status' => true,
            'data' => $finalData
        ]);
    }


    // Voucher Listing

    public function vouchers_list(Request $request)
    {
        // Filters
        $filterParty = $request->input('f_party');
        $filterType  = $request->input('f_type');
        $filterFrom  = $request->input('f_from');
        $filterTo    = $request->input('f_to');

        // Base Listing Query
        $query = DB::table('vouchers as v')
            ->leftJoin('customers as p', 'p.id', '=', 'v.party_id')
            ->select(
                'v.*',
                'p.company_name'
            );

        // Apply Filters
        if (!empty($filterParty)) {
            $query->where('v.party_id', $filterParty);
        }

        if (!empty($filterType)) {
            $query->where('v.voucher_type', $filterType);
        }

        if (!empty($filterFrom)) {
            $query->whereDate('v.voucher_date', '>=', $filterFrom);
        }

        if (!empty($filterTo)) {
            $query->whereDate('v.voucher_date', '<=', $filterTo);
        }

        // Voucher List
        $vouchers = (clone $query)
            ->orderByDesc('v.id')
            ->paginate(20)
            ->withQueryString();


        // Separate Totals Query
        $totalsQuery = DB::table('vouchers as v');

        // Apply Same Filters
        if (!empty($filterParty)) {
            $totalsQuery->where('v.party_id', $filterParty);
        }

        if (!empty($filterType)) {
            $totalsQuery->where('v.voucher_type', $filterType);
        }

        if (!empty($filterFrom)) {
            $totalsQuery->whereDate('v.voucher_date', '>=', $filterFrom);
        }

        if (!empty($filterTo)) {
            $totalsQuery->whereDate('v.voucher_date', '<=', $filterTo);
        }

        // Calculate Credit and Debit
        $totals = $totalsQuery->selectRaw("
            COALESCE(SUM(CASE
                WHEN v.voucher_type = 'CR' THEN v.amount
                ELSE 0
            END), 0) as total_credit,

            COALESCE(SUM(CASE
                WHEN v.voucher_type = 'DR' THEN v.amount
                ELSE 0
            END), 0) as total_debit
        ")->first();

        $totalCredit = $totals->total_credit;
        $totalDebit  = $totals->total_debit;

        // Net Balance
        $netBalance = $totalCredit - $totalDebit;


        // Parties for Filter
        $parties = DB::table('customers')
            ->select('id', 'company_name')
            ->orderBy('company_name', 'ASC')
            ->get();


        return view('admin.saleOrders.vouchers_list', compact(
            'vouchers',
            'parties',
            'filterParty',
            'filterType',
            'filterFrom',
            'filterTo',
            'totalCredit',
            'totalDebit',
            'netBalance'
        ));
    }

    // Delete Voucher
    public function vouchers_delete($id)
    {
        try {

            $voucher = DB::table('vouchers')
                ->where('id', $id)
                ->first();

            if (!$voucher) {
                return redirect()->route('vouchers_list')
                    ->with('error', 'Voucher not found!');
            }

            DB::table('vouchers')
                ->where('id', $id)
                ->delete();

            return redirect()->route('vouchers_list')
                ->with('success', 'Voucher Deleted Successfully!');

        } catch (\Exception $e) {

            return redirect()->route('vouchers_list')->with('error', 'Error: ' . $e->getMessage());
        }
    }


    public function vouchers_ledger(Request $request)
    {
        // -----------------------------------------
        // 1. Filters and default financial year
        // -----------------------------------------

        $today = Carbon::today();

        $financialYearStart = $today->month >= 4
            ? Carbon::create($today->year, 4, 1)
            : Carbon::create($today->year - 1, 4, 1);

        $filterParty = $request->f_party;
        $filterOrderType = $request->f_order_type;

        $filterFrom = $request->f_from
            ?: $financialYearStart->format('Y-m-d');

        $filterTo = $request->f_to
            ?: $today->format('Y-m-d');

        // Validate date range
        $request->validate([
            'f_party'      => 'nullable|integer',
            'f_order_type' => 'nullable|in:PO,SO',
            'f_from'       => 'nullable|date',
            'f_to'         => 'nullable|date|after_or_equal:f_from',
        ]);

        $fromDate = Carbon::parse($filterFrom)->startOfDay();
        $toDate = Carbon::parse($filterTo)->endOfDay();

        // -----------------------------------------
        // 2. Parties
        // -----------------------------------------

        $parties = DB::table('customers')
            ->select('id', 'company_name')
            ->orderBy('company_name')
            ->get();

        $selectedPartyName = '';

        if ($filterParty) {
            $selectedPartyName = DB::table('customers')
                ->where('id', $filterParty)
                ->value('company_name') ?? '';
        }

        // -----------------------------------------
        // 3. Prepare entries array
        // -----------------------------------------

        $entries = [];

        /*
         * IMPORTANT BUSINESS LOGIC:
         *
         * PO = DEBIT
         * SO = CREDIT
         * Voucher CR = CREDIT
         * Voucher DR = DEBIT
         */

        // -----------------------------------------
        // 4. Purchase Orders (PO) = DEBIT
        // -----------------------------------------

        if (!$filterOrderType || $filterOrderType == 'PO') {

            $poQuery = DB::table('purchase_orders as po')
                ->leftJoin(
                    'customers as p',
                    'p.id',
                    '=',
                    'po.cust_id'
                )
                ->leftJoin(
                    'purchase_order_items as poi',
                    'poi.purchase_order_id',
                    '=',
                    'po.id'
                )
                ->select(
                    'po.id',
                    'po.cust_id',
                    'po.created_at',
                    'p.company_name',
                    DB::raw('COALESCE(SUM(poi.rate * poi.qty), 0) as total_amount')
                )
                ->groupBy(
                    'po.id',
                    'po.cust_id',
                    'po.created_at',
                    'p.company_name'
                );

            if ($filterParty) {
                $poQuery->where('po.cust_id', $filterParty);
            }

            $purchaseOrders = $poQuery->get();

            foreach ($purchaseOrders as $po) {

                $amount = (float) $po->total_amount;

                $entries[] = [
                    'date'         => $po->created_at,
                    'doc_no'       => 'PO-' . $po->id,
                    'company_name' => $po->company_name ?? '',
                    'entry_type'   => 'PO',
                    'po_id'        => $po->id,
                    'so_id'        => null,
                    'particulars'  => 'Purchase Order',
                    'mode'         => '-',

                    // PO = DEBIT
                    'cr_amount'    => 0,
                    'dr_amount'    => $amount,

                    'sort_id'      => $po->id,
                ];
            }
        }

        // -----------------------------------------
        // 5. Sales Orders (SO) = CREDIT
        // -----------------------------------------

        if (!$filterOrderType || $filterOrderType == 'SO') {

            $soQuery = DB::table('sale_orders as so')
                ->leftJoin(
                    'customers as p',
                    'p.id',
                    '=',
                    'so.customer_id'
                )
                ->leftJoin(
                    'sale_order_items as soi',
                    'soi.sale_order_id',
                    '=',
                    'so.id'
                )
                ->select(
                    'so.id',
                    'so.customer_id',
                    'so.created_at',
                    'p.company_name',
                    DB::raw('COALESCE(SUM(soi.sale_item_prices * soi.item_qty), 0) as total_amount')
                )
                ->groupBy(
                    'so.id',
                    'so.customer_id',
                    'so.created_at',
                    'p.company_name'
                );

            if ($filterParty) {
                $soQuery->where('so.customer_id', $filterParty);
            }

            $saleOrders = $soQuery->get();

            foreach ($saleOrders as $so) {

                $amount = (float) $so->total_amount;

                $entries[] = [
                    'date'         => $so->created_at,
                    'doc_no'       => 'SO-' . $so->id,
                    'company_name' => $so->company_name ?? '',
                    'entry_type'   => 'SO',
                    'po_id'        => null,
                    'so_id'        => $so->id,
                    'particulars'  => 'Sales Order',
                    'mode'         => '-',

                    // SO = CREDIT
                    'cr_amount'    => $amount,
                    'dr_amount'    => 0,

                    'sort_id'      => $so->id,
                ];
            }
        }

        // -----------------------------------------
        // 6. Vouchers
        // -----------------------------------------

        $voucherQuery = DB::table('vouchers as v')
            ->leftJoin(
                'customers as p',
                'p.id',
                '=',
                'v.id'
            )
            ->select(
                'v.id',
                'v.party_id',
                'v.po_id',
                'v.so_id',
                'v.voucher_no',
                'v.voucher_type',
                'v.amount',
                'v.voucher_date',
                'v.narration',
                'v.payment_mode',
                'p.company_name'
            );

        if ($filterParty) {
            $voucherQuery->where('v.party_id', $filterParty);
        }

        $vouchers = $voucherQuery->get();

        foreach ($vouchers as $voucher) {

            $amount = (float) $voucher->amount;

            $isCredit = strtoupper($voucher->voucher_type) == 'CR';

            $entries[] = [
                'date'         => $voucher->voucher_date,
                'doc_no'       => $voucher->voucher_no,
                'company_name' => $voucher->company_name ?? '',
                'entry_type'   => 'VOUCHER',
                'po_id'        => $voucher->po_id,
                'so_id'        => $voucher->so_id,
                'particulars'  => $voucher->narration ?: 'Voucher Entry',
                'mode'         => $voucher->payment_mode ?: '-',

                // Voucher CR = CREDIT, DR = DEBIT
                'cr_amount'    => $isCredit ? $amount : 0,
                'dr_amount'    => $isCredit ? 0 : $amount,

                'sort_id'      => $voucher->id,
            ];
        }

        // -----------------------------------------
        // 7. Sort all entries by date
        // -----------------------------------------

        usort($entries, function ($a, $b) {

            $dateCompare = strtotime($a['date']) <=> strtotime($b['date']);

            if ($dateCompare !== 0) {
                return $dateCompare;
            }

            return $a['sort_id'] <=> $b['sort_id'];
        });

        // -----------------------------------------
        // 8. Calculate opening and period balances
        // -----------------------------------------

        $openingBalance = 0;
        $totalCredit = 0;
        $totalDebit = 0;
        $inRangeEntries = [];

        foreach ($entries as $entry) {

            $entryDate = Carbon::parse($entry['date']);

            $netAmount = $entry['cr_amount'] - $entry['dr_amount'];

            // Before selected From Date = Opening Balance
            if ($entryDate->lt($fromDate)) {

                $openingBalance += $netAmount;

                continue;
            }

            // After selected To Date = Ignore
            if ($entryDate->gt($toDate)) {
                continue;
            }

            // Entries within selected date range
            $inRangeEntries[] = $entry;

            $totalCredit += $entry['cr_amount'];
            $totalDebit += $entry['dr_amount'];
        }

        // -----------------------------------------
        // 9. Closing Balance
        // -----------------------------------------

        $closingBalance = $openingBalance + $totalCredit - $totalDebit;

        // -----------------------------------------
        // 10. Return Blade
        // -----------------------------------------

        return view('admin.saleOrders.vouchers_ledger', compact(
            'parties',
            'filterParty',
            'filterOrderType',
            'filterFrom',
            'filterTo',
            'selectedPartyName',
            'openingBalance',
            'totalCredit',
            'totalDebit',
            'closingBalance',
            'inRangeEntries'
        ));
    }

}
