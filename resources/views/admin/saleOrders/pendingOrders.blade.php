@extends('layouts.app')

@section('title', 'Client Wise Pending Orders')

@section('content')

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">

<div class="container-fluid">

    {{-- Page Heading --}}
    <div class="row mb-3">
        <div class="col-md-6">
            <h4>PENDING ORDERS</h4>
        </div>

        <div class="col-md-6 text-end">
            <a href="{{ url('admin/dashboard') }}" class="btn btn-danger">
                Dashboard
            </a>

            <button onclick="window.print()" class="btn btn-danger">
                <i class="fa fa-print"></i> Print
            </button>
        </div>
    </div>

    <h5 class="mb-3">Customerwise Pending Orders</h5>
    <hr>

    {{-- Customer Filter --}}
    <form method="GET"
          action="{{ url()->current() }}"
          class="row mb-4">

        <div class="col-md-4">

            <label class="form-label">Party Name</label>

            <select name="customer_id"
                    id="customer_id"
                    class="form-control">

                <option value="">Search Party Name</option>

                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}"
                        {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                        {{ $customer->customer_name }}
                    </option>
                @endforeach

            </select>

        </div>

        <div class="col-md-3 align-self-end">

            <button type="submit" class="btn btn-danger">
                Apply Filter
            </button>

            <a href="{{ url()->current() }}" class="btn btn-secondary">
                Reset
            </a>

        </div>

    </form>

    {{-- Summary --}}
    <div class="row mb-2 summary-row">

        <div class="col-md-3 summary-item">
            <strong>
                Deal Qty:
                <span class="text-success">
                    {{ number_format($totalDealQty, 3) }}
                </span>
            </strong>
        </div>

        <div class="col-md-3 summary-item">
            <strong>
                Order Qty:
                <span class="text-success">
                    {{ number_format($totalOrderQty, 3) }}
                </span>
            </strong>
        </div>

        <div class="col-md-3 summary-item">
            <strong>
                Dispatch Qty:
                <span class="text-success">
                    {{ number_format($totalDispatchQty, 3) }}
                </span>
            </strong>
        </div>

        <div class="col-md-3 summary-item">
            <strong>
                Pending Qty:
                <span class="text-success">
                    {{ number_format($totalPendingQty, 3) }}
                </span>
            </strong>
        </div>

    </div>

    <br>

    {{-- Orders Table --}}
    <div class="table-responsive">

        <table class="table table-bordered table-hover"
               id="pendingOrdersTable">

            <thead>
                <tr>
                    <th>DATE</th>
                    <th>PARTY NAME</th>
                    <th>PO NO.</th>
                    <th>PAYMENT TERM</th>
                    <th>PRODUCT</th>
                    <th>GRADE</th>
                    <th>SIZE</th>
                    <th>RATE</th>
                    <th>DEAL QTY.</th>
                    <th>ORDER QTY.</th>
                    <th>DISPATCH QTY.</th>
                    <th>PENDING QTY.</th>
                </tr>
            </thead>

            <tbody>

                @forelse($saleOrders as $order)

                    <tr>

                        <td>
                            {{ \Carbon\Carbon::parse($order->created_at)->format('d-m-Y') }}
                        </td>

                        <td>
                            {{ $order->customer_name ?? '-' }}
                        </td>

                        <td>
                            {{ $order->customer_po_no ?? '-' }}
                        </td>

                        <td>
                            {{ $order->payment_term ?? '-' }}
                        </td>

                        <td>
                            @foreach($order->items as $item)
                                <div>
                                    {{ $item['product_name'] ?? '-' }}
                                </div>
                            @endforeach
                        </td>

                        <td>
                            @foreach($order->items as $item)
                                <div>
                                    {{ $item['grade_name'] ?? '-' }}
                                </div>
                            @endforeach
                        </td>

                        <td>
                            @foreach($order->items as $item)
                                <div>
                                    {{ $item['size_name'] ?? '-' }}
                                </div>
                            @endforeach
                        </td>

                        <td>
                            {{ number_format((float)$order->basic_rate, 2) }}
                        </td>

                        <td>
                            @foreach($order->items as $item)
                                <div>
                                    {{ number_format((float)$item['item_qty'], 3) }}
                                </div>
                            @endforeach
                        </td>

                        <td>
                            {{ number_format((float)$order->order_qty, 3) }}
                        </td>

                        <td>
                            {{ number_format($order->dispatch_qty, 3) }}
                            {{ $order->dispatch_units ?? '' }}
                        </td>

                        <td>
                            <strong class="{{ $order->pending_qty > 0 ? 'text-danger' : 'text-success' }}">
                                {{ number_format($order->pending_qty, 3) }}
                            </strong>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="12" class="text-center text-danger">
                            No Pending Orders Found!
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

<style>

    #pendingOrdersTable {
        width: 100%;
        border-collapse: collapse;
    }

    #pendingOrdersTable th {
        background: #f8e9d5;
        color: #333;
        white-space: nowrap;
        font-size: 13px;
        padding: 8px;
    }

    #pendingOrdersTable td {
        font-size: 13px;
        vertical-align: middle;
        padding: 8px;
    }

    /* Searchable Select Dropdown */

    .choices {
        margin-bottom: 0;
    }

    .choices__inner {
        min-height: 38px;
        border-radius: 5px;
        background-color: #fff;
        font-size: 14px;
        border: 1px solid #ced4da;
    }

    .choices__list--dropdown {
        z-index: 9999;
    }

    .choices__input {
        background-color: #fff !important;
        font-size: 14px;
    }

    .choices__list--dropdown .choices__item {
        font-size: 14px;
    }

    /* Print CSS */

    @media print {

        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        body {
            margin: 0 !important;
            padding: 0 !important;
            font-size: 10px !important;
        }

        header,
        nav,
        .navbar,
        .main-header,
        .top-header,
        .sidebar,
        aside,
        footer,
        .btn,
        form,
        .content-header {
            display: none !important;
        }

        .container-fluid {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        h4 {
            font-size: 18px !important;
            margin-bottom: 8px !important;
        }

        h5 {
            font-size: 14px !important;
            margin-bottom: 8px !important;
        }

        hr {
            margin: 5px 0 !important;
        }

        /* Summary All In One Line */

        .summary-row {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            width: 100% !important;
            margin: 10px 0 !important;
        }

        .summary-row .summary-item {
            flex: 0 0 25% !important;
            width: 25% !important;
            max-width: 25% !important;
            white-space: nowrap !important;
            font-size: 11px !important;
            padding: 0 5px !important;
        }

        /* Table Print */

        .table-responsive {
            overflow: visible !important;
            width: 100% !important;
        }

        #pendingOrdersTable {
            width: 100% !important;
            table-layout: auto !important;
            border-collapse: collapse !important;
            font-size: 9px !important;
        }

        #pendingOrdersTable th,
        #pendingOrdersTable td {
            padding: 5px 3px !important;
            font-size: 9px !important;
            white-space: nowrap !important;
            word-break: normal !important;
            overflow-wrap: normal !important;
            vertical-align: middle !important;
            border: 1px solid #333 !important;
        }

        #pendingOrdersTable th {
            background: #f8e9d5 !important;
            color: #000 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        #pendingOrdersTable td div {
            white-space: nowrap !important;
            margin-bottom: 2px;
        }

        #pendingOrdersTable tr {
            page-break-inside: avoid !important;
        }

        .table-responsive {
            page-break-inside: auto !important;
        }

    }

</style>

@endsection

@section('scripts')

<script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const customerSelect = document.getElementById('customer_id');

    if (customerSelect) {

        new Choices(customerSelect, {
            searchEnabled: true,
            searchChoices: true,
            searchFloor: 1,
            searchResultLimit: 1000,
            shouldSort: false,
            itemSelectText: '',
            placeholder: true,
            placeholderValue: 'Search Party Name',
            noResultsText: 'No Party Found',
            noChoicesText: 'No Party Available',
            allowHTML: false
        });

    }

});
</script>

@endsection
