
@extends('layouts.app')

@section('title', 'Work Test Certificate')

@section('content')

@php

    $branch = $branch ?? \App\Models\Branch::first();

    $labResults = collect($labResults ?? []);

    /*
    |--------------------------------------------------------------------------
    | JSON DECODE HELPER
    |--------------------------------------------------------------------------
    */

    $decodeJson = function ($json) {

        if (is_array($json)) {
            return $json;
        }

        if (is_object($json)) {
            return (array) $json;
        }

        if (empty($json)) {
            return [];
        }

        return json_decode($json, true) ?? [];
    };

    /*
    |--------------------------------------------------------------------------
    | DYNAMIC CATEGORY LIST
    |--------------------------------------------------------------------------
    */

    $categories = $labResults
        ->groupBy('category_id')
        ->map(function ($records, $categoryId) {

            $record = $records->first();

            return [
                'id' => (int) $categoryId,
                'name' => $record->composition_name ?? 'N/A',
            ];

        })
        ->sortKeys()
        ->values();

    /*
    |--------------------------------------------------------------------------
    | DYNAMIC PROPERTY LIST
    |--------------------------------------------------------------------------
    */

    $allProperties = $labResults
        ->unique('property_id')
        ->sortBy('property_id')
        ->values();

    /*
    |--------------------------------------------------------------------------
    | CATEGORY WISE ACTUAL / MIN / MAX VALUE MAPPING
    |--------------------------------------------------------------------------
    */

    $categoryActualMaps = [];

    $categoryMinMaps = [];

    $categoryMaxMaps = [];

    foreach ($categories as $category) {

        $categoryId = (int) $category['id'];

        $categoryRecords = $labResults->where(
            'category_id',
            $categoryId
        );

        foreach ($categoryRecords as $record) {

            $actualData = $decodeJson($record->actual_value ?? '[]');

            $minData = $decodeJson($record->min_value ?? '[]');

            $maxData = $decodeJson($record->max_value ?? '[]');

            /*
            |--------------------------------------------------------------------------
            | ACTUAL VALUE
            |--------------------------------------------------------------------------
            */

            foreach ($actualData as $item) {

                $propertyId = (int) ($item['property_id'] ?? 0);

                $gradeCategoryIds = $item['grade_category_id'] ?? [];

                if (!is_array($gradeCategoryIds)) {
                    $gradeCategoryIds = [$gradeCategoryIds];
                }

                $gradeCategoryIds = array_map(
                    'intval',
                    $gradeCategoryIds
                );

                if (
                    $propertyId > 0 &&
                    in_array($categoryId, $gradeCategoryIds, true)
                ) {

                    $categoryActualMaps[$categoryId][$propertyId] =
                        $item['value'] ?? '-';

                }
            }

            /*
            |--------------------------------------------------------------------------
            | MIN VALUE
            |--------------------------------------------------------------------------
            */

            foreach ($minData as $item) {

                $propertyId = (int) ($item['property_id'] ?? 0);

                if ($propertyId > 0) {

                    $categoryMinMaps[$categoryId][$propertyId] =
                        $item['min_value'] ?? '-';

                }
            }

            /*
            |--------------------------------------------------------------------------
            | MAX VALUE
            |--------------------------------------------------------------------------
            */

            foreach ($maxData as $item) {

                $propertyId = (int) ($item['property_id'] ?? 0);

                if ($propertyId > 0) {

                    $categoryMaxMaps[$categoryId][$propertyId] =
                        $item['max_value'] ?? '-';

                }
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DATE AND QUANTITY
    |--------------------------------------------------------------------------
    */

    $issuedDate = $issuedDate ?? now()->format('d-m-Y');

    $totalQuantity = $totalQuantity ??
        (float) ($unloadWeight->received_qty ?? 0);

    /*
    |--------------------------------------------------------------------------
    | LOGO
    |--------------------------------------------------------------------------
    */

    $logoUrl = '';

    if (!empty($branch->logo)) {

        $logoUrl = filter_var(
            $branch->logo,
            FILTER_VALIDATE_URL
        )
            ? $branch->logo
            : asset('storage/' . ltrim($branch->logo, '/'));

    }

@endphp


<style>

* {
    box-sizing: border-box;
}

body {
    background: #f3f5f8;
    font-family: "Arial", "Helvetica", sans-serif;
    color: #202b38;
}

/* MAIN WRAPPER */

.tc-wrapper {
    max-width: 1400px;
    margin: 22px auto;
}

/* TOOLBAR */

.tc-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.tc-toolbar h4 {
    font-size: 22px;
    font-weight: 700;
    color: #183b56;
    letter-spacing: .3px;
}

.tc-print-btn {
    background: #176b87;
    color: #fff;
    border: none;
    padding: 11px 25px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 700;
}

.tc-print-btn:hover {
    background: #124f65;
}

/* PAPER */

.tc-paper {
    background: #fff;
    padding: 30px 32px;
    border: 1px solid #dce1e8;
    box-shadow: 0 3px 18px rgba(0,0,0,.07);
}

/* COMPANY HEADER */

.tc-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 25px;
}

.tc-left {
    width: 20%;
}

.tc-logo {
    width: 160px;
    max-height: 110px;
    object-fit: contain;
}

.tc-company {
    width: 80%;
    text-align: right;
}

.tc-company h2 {
    font-size: 27px;
    font-weight: 800;
    margin: 0 0 10px;
    color: #183b56;
    text-transform: uppercase;
    letter-spacing: .6px;
    line-height: 1.3;
}

.tc-company p {
    margin: 5px 0;
    font-size: 13px;
    font-weight: 500;
    line-height: 1.5;
}

.tc-company .tc-address {
    font-size: 15px !important;
    font-weight: 700;
}

.tc-company .tc-certificate-heading {
    font-size: 13px !important;
    font-weight: 800;
    letter-spacing: .3px;
}

.tc-divider {
    border: none;
    border-top: 2px solid #183b56;
    margin: 15px 0;
}

/* CERTIFICATE TITLE */

.tc-title {
    text-align: center;
    font-size: 23px;
    font-weight: 800;
    margin: 20px 0;
    color: #183b56;
    letter-spacing: 1.5px;
}

/* CUSTOMER DETAILS */

.tc-customer {
    display: flex;
    justify-content: space-between;
    gap: 30px;
    margin: 22px 0;
    padding: 18px 22px;
    background: #f7f9fb;
    border: 1px solid #dce4eb;
    border-radius: 5px;
}

.tc-customer > div {
    flex: 1;
}

.tc-customer p {
    margin: 9px 0;
    font-size: 14px;
    line-height: 1.6;
    color: #263445;
}

.tc-customer strong {
    color: #183b56;
    font-weight: 700;
}

/* SECTION HEADING */

.tc-section-heading {
    font-size: 16px;
    font-weight: 800;
    color: #183b56;
    border-left: 5px solid #176b87;
    padding: 12px 15px;
    margin: 24px 0 12px;
    background: #f0f5f8;
    letter-spacing: .5px;
}

/* TABLE */

.tc-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 12px;
    table-layout: auto;
}

.tc-table th,
.tc-table td {
    border: 1px solid #8996a3;
    padding: 11px 7px;
    text-align: center;
    font-size: 12px;
    color: #263445;
    overflow-wrap: anywhere;
    vertical-align: middle;
    line-height: 1.5;
}

/* TABLE FIRST HEADER */

.tc-table thead tr:first-child th {
    background: #183b56;
    color: #fff;
    font-size: 13px;
    font-weight: 800;
    padding: 13px 6px;
    letter-spacing: .3px;
}

/* TABLE SECOND HEADER */

.tc-table thead tr:nth-child(2) th {
    background: #dceaf1;
    color: #183b56;
    font-size: 12px;
    font-weight: 800;
    padding: 11px 6px;
}

/* TABLE BODY */

.tc-table tbody td,
.tc-table tbody th {
    background: #fff;
    font-size: 12px;
    font-weight: 500;
}

.tc-table tbody tr:nth-child(even) td {
    background: #f7f9fb;
}

/* CATEGORY */

.tc-table .category-name {
    background: #edf3f6 !important;
    color: #183b56;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
    letter-spacing: .3px;
}

/* MIN MAX ACTUAL VALUES */

.tc-value-box {
    display: flex;
    flex-direction: column;
    gap: 5px;
    text-align: left;
    min-width: 75px;
}

.tc-value-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
    font-size: 11px;
    line-height: 1.5;
}

.tc-value-label {
    font-weight: 800;
}

.tc-min {
    color: #198754;
}

.tc-max {
    color: #dc3545;
}

.tc-actual {
    color: #183b56;
}

.tc-value-number {
    font-weight: 700;
    color: #263445;
}

/* TOTAL */

.tc-table .tc-total td {
    background: #e7eef3 !important;
    font-size: 13px;
    font-weight: 800;
    color: #183b56;
    padding: 13px 7px;
}

/* FOOTER */

.tc-footer {
    display: flex;
    justify-content: space-between;
    margin-top: 28px;
    padding: 18px 22px;
    gap: 20px;
    background: #f7f9fb;
    border: 1px solid #dce4eb;
}

.tc-footer p {
    font-size: 14px;
    margin: 8px 0;
    color: #263445;
}

/* NOTES */

.tc-notes {
    text-align: center;
    margin-top: 25px;
    font-size: 13px;
    font-weight: 600;
    font-style: italic;
    line-height: 1.8;
}

/* SIGNATURE */

.tc-signature {
    display: flex;
    justify-content: space-between;
    margin-top: 70px;
    gap: 25px;
    page-break-inside: avoid;
}

.tc-signature-box {
    width: 30%;
    text-align: center;
    font-size: 13px;
    font-weight: 700;
}

.tc-signature-line {
    border-top: 1px solid #000;
    margin-bottom: 10px;
}

/* PRINT SETTINGS */

@media print {

    @page {
        size: A4 landscape;
        margin: 7mm;
    }

    html,
    body {
        width: 100%;
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
        color: #000 !important;
        font-family: Arial, sans-serif;
    }

    .no-print,
    header,
    nav,
    .sidebar,
    .main-sidebar,
    .main-header,
    footer {
        display: none !important;
    }

    .container-fluid {
        margin: 0 !important;
        padding: 0 !important;
    }

    .tc-wrapper {
        width: 100%;
        max-width: 100%;
        margin: 0;
    }

    .tc-paper {
        padding: 5px;
        border: none;
        box-shadow: none;
    }

    .tc-company h2 {
        font-size: 22px !important;
    }

    .tc-company p {
        font-size: 10px !important;
    }

    .tc-title {
        font-size: 18px !important;
        margin: 12px 0;
    }

    .tc-customer {
        padding: 10px 14px;
        margin: 12px 0;
    }

    .tc-customer p {
        font-size: 10px !important;
        margin: 5px 0;
    }

    .tc-section-heading {
        font-size: 12px !important;
        padding: 8px 10px;
        margin: 12px 0 8px;
    }

    .tc-table {
        width: 100%;
        page-break-inside: auto;
    }

    .tc-table thead {
        display: table-header-group;
    }

    .tc-table tr {
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .tc-table th,
    .tc-table td {
        font-size: 9px !important;
        padding: 7px 4px !important;
        border: 1px solid #000 !important;
        line-height: 1.3;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .tc-table thead tr:first-child th {
        background: #183b56 !important;
        color: #fff !important;
    }

    .tc-table thead tr:nth-child(2) th {
        background: #dceaf1 !important;
        color: #183b56 !important;
    }

    .tc-table .category-name {
        background: #edf3f6 !important;
        color: #183b56 !important;
    }

    .tc-table .tc-total td {
        background: #e7eef3 !important;
        font-size: 10px !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    /* MIN MAX ACTUAL PRINT */

    .tc-value-box {
        gap: 3px !important;
    }

    .tc-value-row {
        font-size: 8px !important;
        line-height: 1.4 !important;
        gap: 4px !important;
    }

    .tc-min {
        color: #198754 !important;
    }

    .tc-max {
        color: #dc3545 !important;
    }

    .tc-actual {
        color: #183b56 !important;
    }

    .tc-value-number {
        color: #000 !important;
    }

    .tc-footer {
        padding: 10px 14px;
        margin-top: 15px;
    }

    .tc-footer p {
        font-size: 10px !important;
    }

    .tc-signature {
        margin-top: 45px;
    }

    .tc-signature-box {
        font-size: 10px !important;
    }

}

</style>


<div class="container-fluid">

    <div class="tc-wrapper">

        {{-- TOOLBAR --}}

        <div class="tc-toolbar no-print">

            <h4>Work Test Certificate</h4>

            <button type="button"
                    class="tc-print-btn"
                    onclick="window.print()">

                <i class="fa fa-print"></i>
                Print TC

            </button>

        </div>


        <div class="tc-paper" id="DivIdToPrint">

            {{-- COMPANY HEADER --}}

            <div class="tc-header">

                <div class="tc-left">

                    @if($logoUrl)

                        <img src="{{ $logoUrl }}"
                             class="tc-logo"
                             alt="Company Logo">

                    @endif

                </div>


                <div class="tc-company">

                    <h2>
                        {{ strtoupper($branch->company_name ?? '') }}
                    </h2>

                    <p class="tc-address">
                        {{ $branch->address ?? '' }}
                    </p>

                    <p class="tc-certificate-heading">
                        WORK TEST CERTIFICATE FOR HOT ROLLED
                        MEDIUM AND HIGH TENSILE STRUCTURAL STEEL
                    </p>

                    <p>
                        <strong>Contact Us:</strong>
                        {{ $branch->phone ?? 'N/A' }}
                    </p>

                    <p>
                        <strong>Email:</strong>
                        {{ $branch->email ?? 'N/A' }}

                        |

                        <strong>Website:</strong>
                        {{ $branch->website ?? 'N/A' }}
                    </p>

                    <p>
                        <strong>GSTIN:</strong>
                        {{ strtoupper($branch->gst ?? 'N/A') }}

                        |

                        <strong>PAN:</strong>
                        {{ strtoupper($branch->pan ?? 'N/A') }}
                    </p>

                </div>

            </div>


            <hr class="tc-divider">


            {{-- CERTIFICATE TITLE --}}

            <div class="tc-title">
                WORK TEST CERTIFICATE
            </div>


            <hr class="tc-divider">


            {{-- CUSTOMER DETAILS --}}

            <div class="tc-customer">

                <div>

                    <p>
                        <strong>M/S:</strong>
                        {{ $unloadWeight->company_name ?? 'N/A' }}
                    </p>

                    <p>
                        <strong>Address:</strong>
                        {{ $unloadWeight->address ?? 'N/A' }}

                        {{ !empty($unloadWeight->city_name)
                            ? ', '.$unloadWeight->city_name
                            : '' }}
                    </p>

                    <p>
                        <strong>Mobile:</strong>
                        {{ $unloadWeight->mobile ?? 'N/A' }}
                    </p>

                    <p>
                        <strong>Email:</strong>
                        {{ $unloadWeight->email ?? 'N/A' }}
                    </p>

                </div>


                <div>

                    <p>
                        <strong>GSTIN:</strong>
                        {{ strtoupper($unloadWeight->gst_no ?? 'N/A') }}
                    </p>

                    <p>
                        <strong>Certificate No:</strong>
                        TC-{{ $unloadWeight->id ?? '' }}
                    </p>

                    <p>
                        <strong>Truck No:</strong>
                        {{ strtoupper($unloadWeight->truckno ?? 'N/A') }}
                    </p>

                </div>

            </div>


            {{-- MATERIAL TABLE HEADING --}}

            <div class="tc-section-heading">
                Material Details & Test Results
            </div>


            {{-- MATERIAL TEST TABLE --}}

            <table class="tc-table">

                <thead>

                    <tr>

                        <th rowspan="2">Order No.</th>

                        <th rowspan="2">Product</th>

                        <th rowspan="2">Size</th>

                        <th rowspan="2">Grade</th>

                        <th rowspan="2">Qty (MT)</th>

                        <th colspan="{{ $allProperties->count() + 1 }}">
                            COMPOSITION
                        </th>

                    </tr>

                    <tr>

                        <th>Properties Name</th>

                        @foreach($allProperties as $property)

                            <th>

                                {{ $property->property_name ?? 'N/A' }}

                                ({{ $property->unit_name ?? $property->unit ?? '' }})

                                <br>

                                <small>
                                    MIN | MAX | ACTUAL
                                </small>

                            </th>

                        @endforeach

                    </tr>

                </thead>


                <tbody>

                    @php
                        $categoryCount = $categories->count();
                    @endphp


                    {{-- DYNAMIC CATEGORY ROWS --}}

                    @foreach($categories as $category)

                        <tr>

                            @if($loop->first)

                                <td rowspan="{{ $categoryCount }}">
                                    {{ $unloadWeight->purchase_order_item_id ?? '-' }}
                                </td>

                                <td rowspan="{{ $categoryCount }}">
                                    {{ $unloadWeight->product_name ?? '-' }}
                                </td>

                                <td rowspan="{{ $categoryCount }}">
                                    {{ $unloadWeight->size_name ?? '-' }}
                                </td>

                                <td rowspan="{{ $categoryCount }}">
                                    {{ $unloadWeight->grade_name ?? '-' }}
                                </td>

                                <td rowspan="{{ $categoryCount }}">
                                    {{ number_format((float)($unloadWeight->received_qty ?? 0), 3) }}
                                </td>

                            @endif


                            {{-- CATEGORY NAME --}}

                            <th class="category-name">

                                {{ strtoupper($category['name']) }}

                            </th>


                            {{-- PROPERTY ID WISE MIN / MAX / ACTUAL VALUES --}}

                            @foreach($allProperties as $property)

                                @php

                                    $propertyId = (int) $property->property_id;

                                    $categoryId = (int) $category['id'];

                                    /*
                                    |--------------------------------------------------------------------------
                                    | ACTUAL VALUE
                                    |--------------------------------------------------------------------------
                                    */

                                    $actualValue =
                                        $categoryActualMaps[$categoryId][$propertyId]
                                        ?? '-';

                                    /*
                                    |--------------------------------------------------------------------------
                                    | MIN VALUE
                                    |--------------------------------------------------------------------------
                                    */

                                    $minValue =
                                        $categoryMinMaps[$categoryId][$propertyId]
                                        ?? '-';

                                    /*
                                    |--------------------------------------------------------------------------
                                    | MAX VALUE
                                    |--------------------------------------------------------------------------
                                    */

                                    $maxValue =
                                        $categoryMaxMaps[$categoryId][$propertyId]
                                        ?? '-';

                                @endphp


                                <td>

                                    <div class="tc-value-box">

                                        {{-- MIN VALUE --}}

                                        <div class="tc-value-row">

                                            <span class="tc-value-label tc-min">
                                                MIN:
                                            </span>

                                            <span class="tc-value-number">
                                                {{ is_numeric($minValue) ? rtrim(rtrim(number_format((float)$minValue, 4, '.', ''), '0'), '.') : $minValue }}
                                            </span>

                                        </div>


                                        {{-- MAX VALUE --}}

                                        <div class="tc-value-row">

                                            <span class="tc-value-label tc-max">
                                                MAX:
                                            </span>

                                            <span class="tc-value-number">
                                                {{ is_numeric($maxValue) ? rtrim(rtrim(number_format((float)$maxValue, 4, '.', ''), '0'), '.') : $maxValue }}
                                            </span>

                                        </div>


                                        {{-- ACTUAL VALUE --}}

                                        <div class="tc-value-row">

                                            <span class="tc-value-label tc-actual">
                                                ACTUAL:
                                            </span>

                                            <span class="tc-value-number">
                                                {{ $actualValue }}
                                            </span>

                                        </div>

                                    </div>

                                </td>

                            @endforeach

                        </tr>

                    @endforeach


                    {{-- EMPTY CATEGORY MESSAGE --}}

                    @if($categories->isEmpty())

                        <tr>

                            <td colspan="{{ $allProperties->count() + 7 }}">
                                No lab test results found.
                            </td>

                        </tr>

                    @endif


                    {{-- TOTAL QUANTITY --}}

                    <tr class="tc-total">

                        <td colspan="4" style="text-align:right;">

                            Total Quantity (MT)

                        </td>

                        <td>

                            {{ number_format((float)$totalQuantity, 3) }}

                        </td>

                        <td colspan="{{ $allProperties->count() + 2 }}"></td>

                    </tr>

                </tbody>

            </table>


            {{-- FOOTER --}}

            <div class="tc-footer">


            </div>

        </div>

    </div>

</div>

@endsection
