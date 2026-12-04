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

}
