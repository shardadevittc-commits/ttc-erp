@extends('layouts.app')

@section('title', 'Vouchers Ledger')

@section('content')

<div class="main-content-inner">

    <div class="page-header">
        <h1 class="page-heading h6 ebold">Party Ledger</h1>

        <ul class="list-inline breadcrumb d-none d-md-flex">
            <li class="breadcrumb-item">Home</li>
            <li class="breadcrumb-item">Vouchers</li>
            <li class="breadcrumb-item">Party Ledger</li>
        </ul>
    </div>

    {{-- Filters --}}
    <div class="article mb-4">
        <div class="article-heading">
            <h5><i class="bi bi-funnel"></i> Ledger Filters</h5>
        </div>

        <div class="article-content">

            <form method="GET" action="{{ route('vouchers_ledger') }}" id="ledgerFilterForm">

                <div class="row align-items-end">

                    <div class="col-lg-3 col-md-6 mb-3">
                        <label class="ledger-label">Select Party</label>

                        <select name="f_party" id="f_party" class="form-control">
                            <option value="">All Parties (Combined Ledger)</option>

                            @foreach($parties as $party)
                                <option value="{{ $party->id }}"
                                    {{ $filterParty == $party->id ? 'selected' : '' }}>
                                    {{ $party->company_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-6 mb-3">
                        <label class="ledger-label">Order Type</label>

                        <select name="f_order_type" id="f_order_type" class="form-control">
                            <option value="">All (PO & SO)</option>

                            <option value="PO"
                                {{ $filterOrderType == 'PO' ? 'selected' : '' }}>
                                PO (Purchase)
                            </option>

                            <option value="SO"
                                {{ $filterOrderType == 'SO' ? 'selected' : '' }}>
                                SO (Sales)
                            </option>
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-6 mb-3">
                        <label class="ledger-label">From Date</label>

                        <input type="date"
                               name="f_from"
                               id="f_from"
                               class="form-control"
                               value="{{ $filterFrom }}">
                    </div>

                    <div class="col-lg-2 col-md-6 mb-3">
                        <label class="ledger-label">To Date</label>

                        <input type="date"
                               name="f_to"
                               id="f_to"
                               class="form-control"
                               value="{{ $filterTo }}">
                    </div>

                    <div class="col-lg-3 col-md-12 mb-3">
                        <div class="d-flex flex-wrap ledger-buttons">

                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="bi bi-search"></i> Filter
                            </button>

                            <a href="{{ route('vouchers_ledger') }}"
                               class="btn btn-secondary btn-sm">
                                <i class="bi bi-arrow-counterclockwise"></i> Reset
                            </a>

                            <button type="button"
                                    onclick="window.print()"
                                    class="btn btn-dark btn-sm">
                                <i class="bi bi-printer"></i> Print
                            </button>

                        </div>
                    </div>

                </div>
            </form>

        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="row mb-4">

        <div class="col-md-4 mb-3">
            <div class="ledger-summary credit-summary">
                <div class="summary-title">Total Credit</div>
                <div class="summary-value">
                    ₹ {{ number_format($totalCredit, 2) }}
                </div>
                <i class="bi bi-arrow-down-circle-fill summary-icon"></i>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="ledger-summary debit-summary">
                <div class="summary-title">Total Debit</div>
                <div class="summary-value">
                    ₹ {{ number_format($totalDebit, 2) }}
                </div>
                <i class="bi bi-arrow-up-circle-fill summary-icon"></i>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="ledger-summary balance-summary">
                <div class="summary-title">Closing Balance</div>

                <div class="summary-value">
                    ₹ {{ number_format(abs($closingBalance), 2) }}

                    <small>
                        @if(abs($closingBalance) < 0.01)
                            (Settled)
                        @elseif($closingBalance > 0)
                            (CR)
                        @else
                            (DR)
                        @endif
                    </small>
                </div>

                <i class="bi bi-wallet2 summary-icon"></i>
            </div>
        </div>

    </div>

    {{-- Ledger Table --}}
    <div class="article ledger-article">

        <div class="ledger-header">

            <div>
                <h5>
                    <i class="bi bi-journal-text"></i>
                    {{ $filterParty ? $selectedPartyName : 'All Parties Ledger' }}
                </h5>

                <small>
                    Ledger Period:
                    {{ \Carbon\Carbon::parse($filterFrom)->format('d-m-Y') }}
                    To
                    {{ \Carbon\Carbon::parse($filterTo)->format('d-m-Y') }}
                </small>
            </div>

            <div class="ledger-header-right">

                @if(abs($closingBalance) < 0.01)
                    <span class="balance-status settled">
                        <i class="bi bi-check-circle-fill"></i> Settled
                    </span>
                @elseif($closingBalance > 0)
                    <span class="balance-status payable">Credit Balance (CR)</span>
                @else
                    <span class="balance-status advance">Debit Balance (DR)</span>
                @endif

                <a href="{{ route('vouchers_add') }}" class="btn btn-add-voucher">
                    <i class="bi bi-plus-circle"></i> Add Voucher
                </a>

            </div>

        </div>

        <div class="article-content p-0">

            <div class="table-responsive">

                <table class="table table-hover table-striped ledger-table">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Doc / Voucher No.</th>

                            @if(!$filterParty)
                                <th>Party Name</th>
                            @endif

                            <th>Type</th>
                            <th>Order No.</th>
                            <th>Particulars / Narration</th>
                            <th>Mode</th>

                            <th class="text-right credit-text">Credit (₹)</th>
                            <th class="text-right debit-text">Debit (₹)</th>
                            <th class="text-right">Balance (₹)</th>
                        </tr>
                    </thead>

                    <tbody>

                        @php
                            $runningBalance = $openingBalance;
                            $sr = 0;
                        @endphp

                        {{-- Opening Balance --}}
                        @if(abs($openingBalance) >= 0.01)

                            <tr class="opening-row">

                                <td>-</td>

                                <td>
                                    {{ \Carbon\Carbon::parse($filterFrom)->format('d-m-Y') }}
                                </td>

                                <td colspan="{{ $filterParty ? 5 : 6 }}">
                                    <strong>Opening Balance (B/F)</strong>
                                </td>

                                <td class="text-right text-success">
                                    {{ $openingBalance > 0
                                        ? number_format($openingBalance, 2)
                                        : '-' }}
                                </td>

                                <td class="text-right text-danger">
                                    {{ $openingBalance < 0
                                        ? number_format(abs($openingBalance), 2)
                                        : '-' }}
                                </td>

                                <td class="text-right font-weight-bold">
                                    ₹ {{ number_format(abs($openingBalance), 2) }}
                                    ({{ $openingBalance > 0 ? 'CR' : 'DR' }})
                                </td>

                            </tr>

                        @endif

                        {{-- Transaction Entries --}}
                        @forelse($inRangeEntries as $entry)

                            @php
                                $sr++;

                                $runningBalance += (
                                    $entry['cr_amount'] - $entry['dr_amount']
                                );
                            @endphp

                            <tr>

                                <td>{{ $sr }}</td>

                                <td>
                                    {{ \Carbon\Carbon::parse($entry['date'])->format('d-m-Y') }}
                                </td>

                                <td>
                                    <strong class="document-number">
                                        {{ $entry['doc_no'] }}
                                    </strong>
                                </td>

                                @if(!$filterParty)
                                    <td>
                                        <strong>{{ $entry['company_name'] }}</strong>
                                    </td>
                                @endif

                                <td>
                                    @if($entry['entry_type'] == 'PO')
                                        <span class="entry-badge po-entry">
                                            <i class="bi bi-box-seam"></i> PURCHASE
                                        </span>
                                    @elseif($entry['entry_type'] == 'SO')
                                        <span class="entry-badge so-entry">
                                            <i class="bi bi-truck"></i> SALE
                                        </span>
                                    @else
                                        <span class="entry-badge voucher-entry">
                                            <i class="bi bi-cash-stack"></i> VOUCHER
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    @if(!empty($entry['po_id']))
                                        <span class="order-badge po-badge">
                                            PO #{{ $entry['po_id'] }}
                                        </span>
                                    @endif

                                    @if(!empty($entry['so_id']))
                                        <span class="order-badge so-badge">
                                            SO #{{ $entry['so_id'] }}
                                        </span>
                                    @endif

                                    @if(empty($entry['po_id']) && empty($entry['so_id']))
                                        -
                                    @endif
                                </td>

                                <td>{{ $entry['particulars'] }}</td>

                                <td>{{ $entry['mode'] }}</td>

                                {{-- Credit --}}
                                <td class="text-right amount-credit">
                                    {{ $entry['cr_amount'] > 0
                                        ? number_format($entry['cr_amount'], 2)
                                        : '-' }}
                                </td>

                                {{-- Debit --}}
                                <td class="text-right amount-debit">
                                    {{ $entry['dr_amount'] > 0
                                        ? number_format($entry['dr_amount'], 2)
                                        : '-' }}
                                </td>

                                {{-- Running Balance --}}
                                <td class="text-right font-weight-bold">

                                    @if(abs($runningBalance) < 0.01)

                                        <span class="text-success">
                                            ₹ 0.00 <small>(Settled)</small>
                                        </span>

                                    @else

                                        <span style="color:{{ $runningBalance > 0 ? '#28a745' : '#dc3545' }}">

                                            ₹ {{ number_format(abs($runningBalance), 2) }}

                                            <small>
                                                ({{ $runningBalance > 0 ? 'CR' : 'DR' }})
                                            </small>

                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            @if(abs($openingBalance) < 0.01)
                                <tr>
                                    <td colspan="{{ $filterParty ? 10 : 11 }}"
                                        class="text-center py-5 text-muted">

                                        <i class="bi bi-inbox" style="font-size:35px;"></i>

                                        <h6 class="mt-2">No Ledger Entries Found</h6>

                                        No transactions found for the selected period.
                                    </td>
                                </tr>
                            @endif

                        @endforelse

                    </tbody>

                    <tfoot>
                        <tr>

                            <td colspan="{{ $filterParty ? 7 : 8 }}"
                                class="text-right">
                                <strong>Total for Period:</strong>
                            </td>

                            <td class="text-right text-success">
                                ₹ {{ number_format($totalCredit, 2) }}
                            </td>

                            <td class="text-right text-danger">
                                ₹ {{ number_format($totalDebit, 2) }}
                            </td>

                            <td class="text-right font-weight-bold">
                                ₹ {{ number_format(abs($closingBalance), 2) }}

                                @if(abs($closingBalance) >= 0.01)
                                    ({{ $closingBalance > 0 ? 'CR' : 'DR' }})
                                @else
                                    (Settled)
                                @endif
                            </td>

                        </tr>
                    </tfoot>

                </table>

            </div>
        </div>

    </div>

</div>

<style>

.page-heading {
    font-weight: 700;
    color: #26364a;
}

.ledger-label {
    font-size: 11px;
    font-weight: 700;
    color: #596579;
    text-transform: uppercase;
    margin-bottom: 7px;
    display: block;
}

#ledgerFilterForm .form-control {
    height: 39px;
    border-radius: 6px;
    border: 1px solid #dce3ed;
    font-size: 13px;
}

.ledger-buttons {
    gap: 6px;
}

.ledger-buttons .btn {
    border-radius: 6px;
    padding: 9px 12px;
    font-weight: 600;
}

.ledger-summary {
    position: relative;
    min-height: 115px;
    border-radius: 12px;
    padding: 20px;
    color: #fff;
    overflow: hidden;
    box-shadow: 0 4px 14px rgba(0,0,0,.07);
}

.credit-summary {
    background: linear-gradient(135deg,#28a745,#20c997);
}

.debit-summary {
    background: linear-gradient(135deg,#dc3545,#e83e8c);
}

.balance-summary {
    background: linear-gradient(135deg,#007bff,#6610f2);
}

.summary-title {
    font-size: 13px;
    font-weight: 600;
}

.summary-value {
    font-size: 25px;
    font-weight: 700;
    margin-top: 10px;
}

.summary-value small {
    font-size: 12px;
}

.summary-icon {
    position: absolute;
    right: 20px;
    top: 35px;
    font-size: 38px;
    opacity: .25;
}

.ledger-article {
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 3px 15px rgba(0,0,0,.06);
}

.ledger-header {
    background: linear-gradient(135deg,#26364a,#40536b);
    color: #fff;
    padding: 17px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.ledger-header h5 {
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 5px;
}

.ledger-header small {
    opacity: .8;
}

.ledger-header-right {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.balance-status {
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.settled {
    background: #28a745;
    color: #fff;
}

.payable {
    background: #dc3545;
    color: #fff;
}

.advance {
    background: #007bff;
    color: #fff;
}

.btn-add-voucher {
    background: #28a745;
    color: #fff !important;
    padding: 9px 15px;
    font-size: 12px;
    font-weight: 700;
    border-radius: 6px;
    text-decoration: none !important;
}

.ledger-table {
    margin-bottom: 0;
    font-size: 12px;
}

.ledger-table thead th {
    background: #f1f5f9;
    color: #334155;
    padding: 13px 10px;
    font-size: 10px;
    text-transform: uppercase;
    white-space: nowrap;
    vertical-align: middle;
}

.ledger-table tbody td {
    padding: 11px 10px;
    vertical-align: middle;
    border-color: #edf0f4;
    color: #475569;
}

.ledger-table tfoot td {
    background: #f1f5f9;
    padding: 13px 10px;
    border-top: 2px solid #dce3ed;
}

.document-number {
    color: #1677e8;
}

.entry-badge {
    display: inline-block;
    padding: 5px 8px;
    font-size: 10px;
    border-radius: 15px;
    font-weight: 700;
    white-space: nowrap;
}

.po-entry {
    background: #d1fae5;
    color: #047857;
}

.so-entry {
    background: #fef3c7;
    color: #92400e;
}

.voucher-entry {
    background: #e0e7ff;
    color: #4338ca;
}

.order-badge {
    display: inline-block;
    padding: 4px 7px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.po-badge {
    background: #e0f2fe;
    color: #0369a1;
}

.so-badge {
    background: #e0e7ff;
    color: #4338ca;
}

.credit-text,
.amount-credit {
    color: #28a745 !important;
    font-weight: 700;
}

.debit-text,
.amount-debit {
    color: #dc3545 !important;
    font-weight: 700;
}

.opening-row td {
    background: #fffbeb !important;
    font-weight: 600;
}

@media(max-width:767px) {
    .ledger-header {
        align-items: flex-start;
    }

    .ledger-header-right {
        width: 100%;
    }

    .ledger-buttons .btn {
        flex: 1;
    }

    .summary-value {
        font-size: 21px;
    }
}

@media print {

    body {
        background: #fff !important;
    }

    .sidebar,
    .header-wrapper,
    .page-header,
    #ledgerFilterForm,
    .btn-add-voucher {
        display: none !important;
    }

    .main-content-inner {
        padding: 0 !important;
        margin: 0 !important;
    }

    .ledger-article {
        box-shadow: none !important;
        border: none !important;
    }

    .ledger-header {
        background: #fff !important;
        color: #000 !important;
        border: 1px solid #000;
    }

    .ledger-table {
        font-size: 9px !important;
    }

    .ledger-table thead th,
    .ledger-table tfoot td {
        background: #eee !important;
        color: #000 !important;
    }

    .ledger-table th,
    .ledger-table td {
        padding: 5px !important;
    }

    @page {
        size: landscape;
        margin: 10mm;
    }
}

</style>

<script>
$(document).ready(function () {

    if ($.fn.select2) {
        $('#f_party').select2({
            width: '100%',
            placeholder: 'Select Party'
        });
    }

    var submitTimer;

    function autoSubmitLedger() {
        clearTimeout(submitTimer);

        submitTimer = setTimeout(function () {
            $('#ledgerFilterForm').submit();
        }, 300);
    }

    $('#f_party').on('change', autoSubmitLedger);

    $('#f_order_type, #f_from, #f_to').on('change', autoSubmitLedger);

});
</script>

@endsection
