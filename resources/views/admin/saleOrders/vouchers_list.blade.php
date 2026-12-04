
@extends('layouts.app')

@section('title', 'View Voucher Listing')

@section('content')

<div class="main-content-inner">

    {{-- Success Message --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    {{-- Error Message --}}
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="row mb-4">

        <div class="col-md-4 mb-3">
            <div class="summary-card credit-card">
                <div class="summary-title">Total Credit (Received)</div>
                <div class="summary-value">
                    ₹ {{ number_format($totalCredit, 2) }}
                </div>
                <i class="bi bi-arrow-down-circle-fill summary-icon"></i>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="summary-card debit-card">
                <div class="summary-title">Total Debit (Paid)</div>
                <div class="summary-value">
                    ₹ {{ number_format($totalDebit, 2) }}
                </div>
                <i class="bi bi-arrow-up-circle-fill summary-icon"></i>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="summary-card net-card"
                 style="background:linear-gradient(135deg,
                 {{ $netBalance >= 0 ? '#007bff,#6610f2' : '#fd7e14,#dc3545' }});">

                <div class="summary-title">Net Balance</div>
                <div class="summary-value">
                    ₹ {{ number_format(abs($netBalance), 2) }}
                    <small>{{ $netBalance >= 0 ? '(CR)' : '(DR)' }}</small>
                </div>
                <i class="bi bi-wallet2 summary-icon"></i>
            </div>
        </div>

    </div>

    {{-- Voucher Article --}}
    <div class="article voucher-article">

        {{-- Heading --}}
        <div class="article-heading flex-heading voucher-heading">

            <div>
                <h5 class="mb-1">All Vouchers</h5>
                <small class="text-muted">View and manage your credit and debit transactions</small>
            </div>

            <a href="{{ route('vouchers_add') }}" class="btn btn-add-voucher">
                Add Voucher
            </a>

        </div>

        <div class="article-content">

            {{-- Filter Form --}}
            <form method="GET"
                  action="{{ route('vouchers_list') }}"
                  id="listFilterForm"
                  class="voucher-filter">

                <div class="filter-heading">
                    <i class="bi bi-funnel-fill"></i>
                    Filter Vouchers
                </div>

                <div class="row align-items-end">

                    {{-- Party --}}
                    <div class="col-lg-3 col-md-6 mb-3">
                        <label class="form-label fw-bold">Party</label>

                        <select name="f_party" id="f_party"
                                class="form-control select2me">

                            <option value="">All Parties</option>

                            @foreach($parties as $party)
                                <option value="{{ $party->id }}"
                                    {{ $filterParty == $party->id ? 'selected' : '' }}>
                                    {{ $party->company_name }}
                                </option>
                            @endforeach

                        </select>
                    </div>

                    {{-- Voucher Type --}}
                    <div class="col-lg-2 col-md-6 mb-3">
                        <label class="form-label fw-bold">Voucher Type</label>

                        <select name="f_type" id="f_type" class="form-control">
                            <option value="">All Types</option>
                            <option value="CR" {{ $filterType == 'CR' ? 'selected' : '' }}>Credit</option>
                            <option value="DR" {{ $filterType == 'DR' ? 'selected' : '' }}>Debit</option>
                        </select>
                    </div>

                    {{-- From Date --}}
                    <div class="col-lg-2 col-md-6 mb-3">
                        <label class="form-label fw-bold">From Date</label>

                        <input type="date" name="f_from" id="f_from"
                               class="form-control" value="{{ $filterFrom }}">
                    </div>

                    {{-- To Date --}}
                    <div class="col-lg-2 col-md-6 mb-3">
                        <label class="form-label fw-bold">To Date</label>

                        <input type="date" name="f_to" id="f_to"
                               class="form-control" value="{{ $filterTo }}">
                    </div>

                    {{-- Buttons --}}
                    <div class="col-lg-3 col-md-12 mb-3">
                        <div class="d-flex flex-wrap filter-buttons">

                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="bi bi-search"></i> Filter
                            </button>

                            <a href="{{ route('vouchers_list') }}"
                               class="btn btn-secondary btn-sm">
                                <i class="bi bi-arrow-counterclockwise"></i> Reset
                            </a>

                        </div>
                    </div>

                </div>
            </form>

            {{-- Voucher Table --}}
            <div class="table-responsive voucher-table-wrapper">

                <table class="table table-hover table-striped" id="voucherTable">

                    <thead class="thead-dark">
                        <tr>
                            <th>#</th>
                            <th>Voucher No.</th>
                            <th>Date</th>
                            <th>Party Name</th>
                            <th>Order No.</th>
                            <th>Type</th>
                            <th>Mode</th>
                            <th>Cheque / Ref</th>
                            <th class="text-right">Amount (₹)</th>
                            <th>Narration</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($vouchers as $index => $row)

                            @php
                                $isCredit = $row->voucher_type == 'CR';
                            @endphp

                            <tr>

                                <td>{{ $vouchers->firstItem() + $index }}</td>

                                <td>
                                    <strong class="voucher-number">
                                        {{ $row->voucher_no }}
                                    </strong>
                                </td>

                                <td>
                                    {{ \Carbon\Carbon::parse($row->voucher_date)->format('d-m-Y') }}
                                </td>

                                <td>
                                    <strong>{{ $row->company_name ?? '-' }}</strong>
                                </td>

                                <td>

                                    @if(!empty($row->so_id))
                                        <span class="order-badge so-badge">
                                            SO #{{ $row->so_id }}
                                        </span>
                                    @endif

                                    @if(!empty($row->po_id))
                                        <span class="order-badge po-badge">
                                            PO #{{ $row->po_id }}
                                        </span>
                                    @endif

                                    @if(empty($row->so_id) && empty($row->po_id))
                                        <span class="text-muted">-</span>
                                    @endif

                                </td>

                                <td>
                                    @if($isCredit)
                                        <span class="type-badge credit-badge">
                                            <i class="bi bi-arrow-down-circle-fill"></i>
                                            CREDIT
                                        </span>
                                    @else
                                        <span class="type-badge debit-badge">
                                            <i class="bi bi-arrow-up-circle-fill"></i>
                                            DEBIT
                                        </span>
                                    @endif
                                </td>

                                <td>{{ $row->payment_mode ?: '-' }}</td>

                                <td>{{ $row->cheque_no ?: '-' }}</td>

                                <td class="text-right fw-bold"
                                    style="color:{{ $isCredit ? '#28a745' : '#dc3545' }};">
                                    {{ number_format($row->amount, 2) }}
                                </td>

                                <td>
                                    <small>{{ $row->narration ?: '-' }}</small>
                                </td>

                                <td class="text-center">
                                    <form method="POST"
                                          action="{{ route('vouchers_delete', $row->id) }}"
                                          onsubmit="return confirm('Are you sure you want to delete this voucher?');">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn btn-delete-voucher"
                                                title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>

                                    </form>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="11" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox" style="font-size:30px;"></i>
                                    <br>
                                    No vouchers found.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>
                </table>

            </div>

            {{-- Pagination --}}
            <div class="d-flex justify-content-between align-items-center flex-wrap mt-3">

                <div class="text-muted mb-2">
                    Showing {{ $vouchers->firstItem() ?? 0 }}
                    to {{ $vouchers->lastItem() ?? 0 }}
                    of {{ $vouchers->total() }} vouchers
                </div>

                <div>
                    {{ $vouchers->links() }}
                </div>

            </div>

        </div>
    </div>

</div>


{{-- CSS --}}
<style>

    /* Page Header */
    .page-header {
        margin-bottom: 22px;
    }

    .page-heading {
        font-weight: 700;
        color: #27364b;
    }

    /* Summary Cards */
    .summary-card {
        position: relative;
        border-radius: 12px;
        padding: 22px;
        color: #fff;
        min-height: 125px;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(0,0,0,.08);
        transition: all .3s ease;
    }

    .summary-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 22px rgba(0,0,0,.13);
    }

    .credit-card {
        background: linear-gradient(135deg,#28a745,#20c997);
    }

    .debit-card {
        background: linear-gradient(135deg,#dc3545,#e83e8c);
    }

    .net-card {
        background: linear-gradient(135deg,#007bff,#6610f2);
    }

    .summary-title {
        font-size: 13px;
        font-weight: 600;
        opacity: .95;
        letter-spacing: .3px;
    }

    .summary-value {
        font-size: 26px;
        font-weight: 700;
        margin-top: 12px;
    }

    .summary-value small {
        font-size: 13px;
        font-weight: 600;
    }

    .summary-icon {
        position: absolute;
        right: 20px;
        top: 35px;
        font-size: 42px;
        opacity: .22;
    }

    /* Main Voucher Box */
    .voucher-article {
        border-radius: 12px;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 3px 18px rgba(0,0,0,.06);
    }

    .voucher-heading {
        padding: 18px 22px !important;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        border-bottom: 1px solid #edf0f4;
    }

    .voucher-heading h5 {
        font-size: 17px;
        font-weight: 700;
        color: #26364a;
    }

    /* Add Voucher Button */
    .btn-add-voucher {
        background: linear-gradient(135deg,#1677e8,#0955bd);
        color: #fff !important;
        border: none;
        padding: 10px 20px;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 10px rgba(22,119,232,.20);
        transition: all .3s ease;
        text-decoration: none !important;
    }

    .btn-add-voucher:hover {
        background: linear-gradient(135deg,#0955bd,#073d8c);
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(22,119,232,.3);
    }

    .btn-add-voucher i {
        font-size: 16px;
    }

    .article-content {
        padding: 20px;
    }

    /* Filter Section */
    .voucher-filter {
        background: #f8faff;
        border: 1px solid #e6ebf3;
        border-radius: 10px;
        padding: 18px 18px 5px;
        margin-bottom: 22px;
    }

    .filter-heading {
        font-size: 14px;
        font-weight: 700;
        color: #34445a;
        margin-bottom: 17px;
    }

    .filter-heading i {
        color: #1677e8;
        margin-right: 6px;
    }

    .voucher-filter label {
        font-size: 11px;
        color: #596579;
        text-transform: uppercase;
        letter-spacing: .5px;
        font-weight: 700;
        margin-bottom: 7px;
    }

    .voucher-filter .form-control {
        height: 39px;
        border: 1px solid #dce3ed;
        border-radius: 6px;
        font-size: 13px;
        background-color: #fff;
        box-shadow: none;
    }

    .voucher-filter .form-control:focus {
        border-color: #1677e8;
        box-shadow: 0 0 0 2px rgba(22,119,232,.08);
    }

    .filter-buttons {
        gap: 8px;
    }

    .filter-buttons .btn {
        border-radius: 6px;
        padding: 8px 15px;
        font-weight: 600;
    }

    /* Table */
    .voucher-table-wrapper {
        border: 1px solid #e9edf3;
        border-radius: 9px;
        overflow-x: auto;
    }

    #voucherTable {
        margin-bottom: 0;
        font-size: 12px;
    }

    #voucherTable thead th {
        background: #26364a;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .3px;
        padding: 13px 11px;
        border: none;
        vertical-align: middle;
    }

    #voucherTable tbody td {
        padding: 12px 11px;
        vertical-align: middle;
        color: #475569;
        border-color: #edf0f4;
    }

    #voucherTable tbody tr:hover {
        background: #f5f9ff;
    }

    #voucherTable th,
    #voucherTable td {
        white-space: nowrap;
    }

    #voucherTable td:nth-child(10) {
        white-space: normal;
        min-width: 150px;
    }

    .voucher-number {
        color: #1677e8;
    }

    /* Order Badges */
    .order-badge {
        display: inline-block;
        font-weight: 700;
        padding: 4px 8px;
        border-radius: 5px;
        font-size: 10px;
        margin: 2px;
    }

    .so-badge {
        background: #e0e7ff;
        color: #4338ca;
    }

    .po-badge {
        background: #e0f2fe;
        color: #0369a1;
    }

    /* Credit / Debit Badges */
    .type-badge {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .credit-badge {
        background: #e6f7ec;
        color: #159447;
    }

    .debit-badge {
        background: #fff0f0;
        color: #dc3545;
    }

    /* Delete Button */
    .btn-delete-voucher {
        width: 32px;
        height: 32px;
        padding: 0;
        border-radius: 6px;
        background: #fff0f0;
        color: #dc3545;
        border: 1px solid #ffdada;
        transition: all .2s ease;
    }

    .btn-delete-voucher:hover {
        background: #dc3545;
        color: #fff;
    }

    /* Pagination */
    .pagination {
        margin-bottom: 0;
    }

    .pagination .page-link {
        border-radius: 5px;
        margin: 0 2px;
    }

    /* Mobile Responsive */
    @media(max-width:767px) {

        .voucher-heading {
            align-items: flex-start;
        }

        .btn-add-voucher {
            width: 100%;
            justify-content: center;
        }

        .article-content {
            padding: 12px;
        }

        .summary-value {
            font-size: 22px;
        }

        .voucher-filter {
            padding: 15px 12px 3px;
        }

        .filter-buttons .btn {
            flex: 1;
        }

    }

</style>


{{-- JavaScript --}}
<script>

$(document).ready(function () {

    // Select2
    if ($.fn.select2) {

        $('#f_party').select2({
            width: '100%',
            placeholder: 'Select Party'
        });

    }

    // Auto Submit Filters
    var submitTimer;

    function autoSubmitList() {

        clearTimeout(submitTimer);

        submitTimer = setTimeout(function () {
            $('#listFilterForm').submit();
        }, 300);

    }

    $('#f_party').on('change', autoSubmitList);

    $('#f_type, #f_from, #f_to').on('change', autoSubmitList);

});

</script>

@endsection
