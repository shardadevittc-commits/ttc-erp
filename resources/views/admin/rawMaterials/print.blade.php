
@extends('layouts.app')

@section('title', 'Work Test Certificate')

@section('content')

@php
    /*
    |--------------------------------------------------------------------------
    | DATA PREPARATION
    |--------------------------------------------------------------------------
    */

    $branch = $branch ?? \App\Models\Branch::first();

    $properties = collect($properties ?? []);
    $propertyMap = $properties->keyBy('property_key');

    $grade = $grade ?? null;

    $issuedDate = $issuedDate ?? now()->format('d-m-Y H:i:s');

    $totalQuantity = $totalQuantity ?? (float) ($unloadWeight->received_qty ?? 0);

    /*
    |--------------------------------------------------------------------------
    | PROPERTY VALUE HELPER
    |--------------------------------------------------------------------------
    */

    $getProperty = function ($key) use ($propertyMap) {
        return $propertyMap->get($key, [
            'property_key' => $key,
            'property_name' => $key,
            'unit' => '',
            'min_value' => '',
            'max_value' => '',
            'actual_value' => '',
        ]);
    };

    /*
    |--------------------------------------------------------------------------
    | DISPLAY HELPER
    |--------------------------------------------------------------------------
    */

    $showValue = function ($value) {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_numeric($value)) {
            $formatted = number_format((float) $value, 4, '.', '');
            return rtrim(rtrim($formatted, '0'), '.');
        }

        return $value;
    };

    /*
    |--------------------------------------------------------------------------
    | ACTUAL VALUE HELPER
    |--------------------------------------------------------------------------
    */

    $actual = function ($key) use ($getProperty) {
        $property = $getProperty($key);
        $value = $property['actual_value'] ?? '';

        return ($value === '' || $value === null) ? '—' : $value;
    };

    /*
    |--------------------------------------------------------------------------
    | GRADE VALUE HELPER
    |--------------------------------------------------------------------------
    */

    $gradeValue = function ($key) use ($grade, $showValue) {
        if (!$grade || !isset($grade->{$key}) || $grade->{$key} === '') {
            return '—';
        }

        return $showValue($grade->{$key});
    };

    /*
    |--------------------------------------------------------------------------
    | MIN MAX HELPERS
    |--------------------------------------------------------------------------
    */

    $minimum = function ($key) use ($getProperty, $showValue) {
        return $showValue($getProperty($key)['min_value'] ?? '');
    };

    $maximum = function ($key) use ($getProperty, $showValue) {
        return $showValue($getProperty($key)['max_value'] ?? '');
    };

    /*
    |--------------------------------------------------------------------------
    | MIN MAX RANGE
    |--------------------------------------------------------------------------
    */

    $range = function ($key) use ($minimum, $maximum) {
        $min = $minimum($key);
        $max = $maximum($key);

        if ($min === '—' && $max === '—') {
            return '—';
        }

        if ($min === '—') {
            return '≤ ' . $max;
        }

        if ($max === '—') {
            return '≥ ' . $min;
        }

        return $min . ' - ' . $max;
    };

    /*
    |--------------------------------------------------------------------------
    | PASS / FAIL VALUE
    |--------------------------------------------------------------------------
    */

    $testValue = function ($key) use ($actual) {
        $value = $actual($key);

        if ($value === '—') {
            return '—';
        }

        if (in_array(strtolower((string) $value), ['1', 'yes', 'true', 'ok', 'pass'])) {
            return 'OK';
        }

        if (in_array(strtolower((string) $value), ['0', 'no', 'false', 'fail'])) {
            return 'NO';
        }

        return $value;
    };

    /*
    |--------------------------------------------------------------------------
    | THICK / THIN VALUE
    |--------------------------------------------------------------------------
    */

    $thickThin = function ($prefix) use ($actual) {
        $thick = $actual($prefix . '_thick');
        $thin = $actual($prefix . '_thin');

        if ($thick === '—' && $thin === '—') {
            return '—';
        }

        return $thin . ' / ' . $thick;
    };

    /*
    |--------------------------------------------------------------------------
    | LOGO
    |--------------------------------------------------------------------------
    */

    $logoUrl = '';

    if (!empty($branch->logo)) {
        $logoUrl = filter_var($branch->logo, FILTER_VALIDATE_URL)
            ? $branch->logo
            : asset('storage/' . ltrim($branch->logo, '/'));
    }

    /*
    |--------------------------------------------------------------------------
    | CHEMICAL COMPOSITION PROPERTIES
    |--------------------------------------------------------------------------
    */

    $chemicalProperties = [
        'cval'  => 'C',
        'pval'  => 'P',
        'cuval' => 'Cu',
        'mnval' => 'Mn',
        'alval' => 'Al',
        'bval'  => 'B',
        'sival' => 'Si',
        'crval' => 'Cr',
        'vval'  => 'V',
        'znval' => 'Zn',
        'sval'  => 'S',
        'moval' => 'Mo',
        'nival' => 'Ni',
        'tival' => 'Ti',
        'feval'  => 'Fe',
    ];
@endphp

<style>
* {
    box-sizing: border-box;
}

body {
    background: #eef2f6;
    font-family: Georgia, "Times New Roman", serif;
    color: #111;
}

.tc-wrapper {
    width: 100%;
    max-width: 1600px;
    margin: 20px auto;
}

.tc-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.tc-toolbar h4 {
    color: #092e5c;
    font-size: 22px;
    font-weight: 800;
}

.tc-print-btn {
    background: #073b78;
    color: #fff;
    padding: 11px 25px;
    border: none;
    border-radius: 4px;
    font-weight: bold;
    cursor: pointer;
}

.tc-paper {
    background: #fff;
    padding: 12px;
    border: 2px solid #123e75;
    outline: 1px solid #123e75;
    outline-offset: -6px;
    box-shadow: 0 4px 20px rgba(0,0,0,.10);
}

.tc-header {
    display: grid;
    grid-template-columns: 24% 76%;
    align-items: center;
    min-height: 115px;
    border-bottom: 3px solid #0b376c;
    padding: 5px 12px 12px;
    gap: 15px;
}

.tc-logo-area {
    text-align: center;
    border-right: 3px solid #123e75;
    padding-right: 15px;
}

.tc-logo {
    max-width: 95%;
    max-height: 100px;
    object-fit: contain;
}

.tc-company {
    text-align: center;
}

.tc-company h1 {
    font-family: Georgia, serif;
    font-size: 35px;
    font-weight: 900;
    color: #082d5d;
    margin: 0 0 4px;
    text-transform: uppercase;
    line-height: 1.1;
}

.tc-company-address {
    font-size: 16px;
    font-weight: bold;
    margin: 5px 0;
}

.tc-company-tagline {
    display: inline-block;
    background: #082d5d;
    color: #fff;
    padding: 5px 25px;
    font-size: 14px;
    font-weight: bold;
    border-radius: 4px;
    margin: 4px 0;
}

.tc-company-contact {
    font-size: 11px;
    margin-top: 4px;
}

.tc-title-wrap {
    text-align: center;
    border-bottom: 3px solid #0b376c;
    margin-bottom: 8px;
}

.tc-title {
    display: inline-block;
    background: #082d5d;
    color: #fff;
    padding: 5px 35px;
    border-radius: 15px;
    font-size: 27px;
    font-weight: 900;
    letter-spacing: 1px;
    margin: 0 0 -1px;
}

.tc-details {
    width: 100%;
    border-collapse: collapse;
    margin: 8px 0 12px;
}

.tc-details td {
    border: 1px solid #444;
    padding: 5px 9px;
    font-size: 13px;
    line-height: 1.3;
}

.tc-details .label {
    font-weight: 800;
    width: 15%;
    white-space: nowrap;
}

.tc-details .colon {
    width: 2%;
    text-align: center;
    font-weight: bold;
}

.tc-details .value {
    width: 33%;
    font-weight: 500;
}

.tc-grid {
    display: grid;
    grid-template-columns: 2fr 1.2fr;
    gap: 10px;
    margin-top: 10px;
}

.tc-grid.equal {
    grid-template-columns: 1fr 1fr;
}

.tc-grid.bottom {
    grid-template-columns: 1fr 1.15fr 0.85fr;
}

.tc-section {
    border: 1px solid #52687d;
    min-width: 0;
    margin-bottom: 6px;
    page-break-inside: avoid;
    break-inside: avoid;
}

.tc-section-title {
    background: #082d5d;
    color: #fff;
    font-size: 14px;
    font-weight: 900;
    padding: 5px 9px;
    line-height: 1.3;
    text-transform: uppercase;
}

.tc-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: auto;
}

.tc-table th,
.tc-table td {
    border: 1px solid #65717c;
    padding: 5px 4px;
    text-align: center;
    font-size: 11px;
    line-height: 1.25;
    vertical-align: middle;
    overflow-wrap: anywhere;
}

.tc-table thead th {
    background: #d9eaf6;
    color: #101820;
    font-weight: 900;
}

.tc-table tbody tr:nth-child(even) td {
    background: #f5f9fc;
}

.tc-table .row-label {
    font-weight: 900;
    background: #e8f1f7;
    text-align: left;
    padding-left: 8px;
    white-space: nowrap;
}

.tc-table .actual-row td {
    background: #dceef9 !important;
    font-weight: 900;
    color: #092e5c;
}

.tc-table .min-row td:first-child,
.tc-table .max-row td:first-child {
    font-weight: 900;
}

.tc-mechanical th,
.tc-mechanical td {
    font-size: 10px;
    padding: 5px 3px;
}

.tc-mechanical .unit {
    font-size: 9px;
    display: block;
}

.tc-micro-box {
    min-height: 80px;
    display: grid;
    grid-template-columns: 25% 75%;
    align-items: center;
    text-align: center;
}

.tc-micro-label {
    height: 100%;
    background: #dceef9;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    border-right: 1px solid #65717c;
}

.tc-micro-value {
    font-size: 15px;
    font-weight: bold;
    padding: 10px;
}

.tc-hardness-content {
    min-height: 80px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    text-align: center;
}

.tc-hardness-content > div {
    display: flex;
    flex-direction: column;
    justify-content: center;
    border-right: 1px solid #65717c;
    padding: 10px;
    font-weight: bold;
}

.tc-hardness-content > div:last-child {
    border-right: 0;
}

.tc-color {
    display: inline-block;
    min-width: 55px;
    min-height: 20px;
    border: 1px solid #333;
    padding: 2px 5px;
    font-weight: bold;
}

.tc-bottom {
    display: grid;
    grid-template-columns: 1.3fr 1.25fr;
    gap: 15px;
    margin-top: 12px;
    align-items: end;
}

.tc-notes {
    font-size: 10px;
    line-height: 1.6;
}

.tc-notes strong {
    color: #092e5c;
    font-size: 13px;
}

.tc-signatures {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    text-align: center;
}

.tc-signature {
    padding: 8px 10px 0;
    border-left: 2px solid #123e75;
    color: #092e5c;
    font-size: 12px;
    font-weight: 900;
}

.tc-signature-line {
    border-top: 1px solid #111;
    margin: 15px 5px 8px;
}

.tc-footer {
    margin-top: 12px;
    background: #06427c;
    color: #fff;
    text-align: center;
    font-size: 15px;
    font-style: italic;
    font-weight: bold;
    padding: 8px;
}

@media print {
    @page {
        size: A4 landscape;
        margin: 5mm;
    }

    html, body {
        width: 100%;
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .no-print,
    header,
    nav,
    footer,
    .sidebar,
    .main-sidebar,
    .main-header {
        display: none !important;
    }

    .container-fluid {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
    }

    .tc-wrapper {
        max-width: 100%;
        width: 100%;
        margin: 0;
    }

    .tc-paper {
        padding: 8px;
        border: 2px solid #123e75;
        outline: none;
        box-shadow: none;
    }

    .tc-header {
        min-height: 95px;
    }

    .tc-company h1 {
        font-size: 29px;
    }

    .tc-title {
        font-size: 23px;
    }

    .tc-details td {
        font-size: 11px;
        padding: 4px 6px;
    }

    .tc-section-title {
        font-size: 12px;
        padding: 4px 7px;
    }

    .tc-table th,
    .tc-table td {
        font-size: 9px !important;
        padding: 4px 3px !important;
        border: 1px solid #333 !important;
    }

    .tc-table thead th {
        background: #d9eaf6 !important;
        color: #000 !important;
    }

    .tc-table .actual-row td {
        background: #dceef9 !important;
    }

    .tc-grid,
    .tc-section,
    .tc-bottom,
    .tc-signatures {
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .tc-section-title,
    .tc-footer {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .tc-footer {
        font-size: 13px;
    }
}

@media screen and (max-width: 768px) {
    .tc-paper {
        overflow-x: auto;
    }

    .tc-header {
        grid-template-columns: 1fr;
    }

    .tc-logo-area {
        border-right: none;
    }

    .tc-grid,
    .tc-grid.equal,
    .tc-grid.bottom {
        grid-template-columns: 1fr;
    }

    .tc-bottom {
        grid-template-columns: 1fr;
    }

    .tc-company h1 {
        font-size: 22px;
    }
}
</style>

<div class="container-fluid">
    <div class="tc-wrapper">

        {{-- PRINT BUTTON --}}
        <div class="tc-toolbar no-print">
            <h4>Work Test Certificate</h4>

            <button type="button"
                    class="tc-print-btn"
                    onclick="window.print()">
                <i class="fa fa-print"></i>
                Print Certificate
            </button>
        </div>

        <div class="tc-paper" id="DivIdToPrint">

            {{-- COMPANY HEADER --}}
            <div class="tc-header">

                <div class="tc-logo-area">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}"
                             class="tc-logo"
                             alt="Company Logo">
                    @else
                        <h2 style="color:#092e5c;font-weight:900;">
                            {{ strtoupper($branch->company_name ?? '') }}
                        </h2>
                    @endif
                </div>

                <div class="tc-company">
                    <h1>{{ strtoupper($branch->company_name ?? '') }}</h1>

                    <p class="tc-company-address">
                        {{ $branch->address ?? '' }}
                    </p>

                    <div class="tc-company-tagline">
                        {{ $branch->tagline ?? 'Bright Bar, HB Wire, HHB Wire, & Heat Treatment' }}
                    </div>

                    <div class="tc-company-contact">
                        Contact: {{ $branch->phone ?? 'N/A' }}
                        |
                        Email: {{ $branch->email ?? 'N/A' }}
                        |
                        GST: {{ $branch->gst ?? 'N/A' }}
                    </div>
                </div>
            </div>

            {{-- CERTIFICATE TITLE --}}
            <div class="tc-title-wrap">
                <span class="tc-title">
                    WORK TEST CERTIFICATE
                </span>
            </div>

            {{-- CUSTOMER DETAILS --}}
            <table class="tc-details">
                <tbody>
                    <tr>
                        <td class="label">Customer</td>
                        <td class="colon">:</td>
                        <td class="value">
                            M/s. {{ $unloadWeight->company_name ?? '—' }}
                        </td>

                        <td class="label">T.C No.</td>
                        <td class="colon">:</td>
                        <td class="value">
                            {{ $certificateNo ?? 'TC/' . ($unloadWeight->id ?? '') }}
                        </td>
                    </tr>

                    <tr>
                        <td class="label">Address</td>
                        <td class="colon">:</td>
                        <td class="value">
                            {{ $unloadWeight->address ?? '—' }}
                            {{ !empty($unloadWeight->city_name) ? ', '.$unloadWeight->city_name : '' }}
                        </td>

                        <td class="label">Dated</td>
                        <td class="colon">:</td>
                        <td class="value">
                            {{ $issuedDate }}
                        </td>
                    </tr>

                    <tr>
                        <td class="label">P.O No. & Dated</td>
                        <td class="colon">:</td>
                        <td class="value">
                            {{ $poNumber ?? $unloadWeight->purchase_order_item_id ?? '—' }}
                        </td>

                        <td class="label">Product</td>
                        <td class="colon">:</td>
                        <td class="value">
                            {{ $unloadWeight->product_name ?? '—' }}
                        </td>
                    </tr>

                    <tr>
                        <td class="label">Vehicle No.</td>
                        <td class="colon">:</td>
                        <td class="value" colspan="4">
                            {{ strtoupper($unloadWeight->truckno ?? '—') }}
                        </td>
                    </tr>
                </tbody>
            </table>

            {{-- SECTION 1 + SECTION 2 --}}
            <div class="tc-grid">

                {{-- CHEMICAL COMPOSITION --}}
                <div class="tc-section">
                    <div class="tc-section-title">
                        1. CHEMICAL COMPOSITION (%)
                    </div>

                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Element</th>
                                @foreach($chemicalProperties as $key => $name)
                                    <th>{{ $name }}</th>
                                @endforeach
                            </tr>
                        </thead>

                        <tbody>
                            <tr class="min-row">
                                <td class="row-label">Min</td>
                                @foreach($chemicalProperties as $key => $name)
                                    <td>{{ $minimum($key) }}</td>
                                @endforeach
                            </tr>

                            <tr class="max-row">
                                <td class="row-label">Max</td>
                                @foreach($chemicalProperties as $key => $name)
                                    <td>{{ $maximum($key) }}</td>
                                @endforeach
                            </tr>

                            <tr class="actual-row">
                                <td class="row-label">Actual</td>
                                @foreach($chemicalProperties as $key => $name)
                                    <td>{{ $showValue($actual($key)) }}</td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- MECHANICAL PROPERTIES --}}
                <div class="tc-section">
                    <div class="tc-section-title">
                        2. MECHANICAL PROPERTIES
                    </div>

                    <table class="tc-table tc-mechanical">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>T.S.<span class="unit">(N/mm²)</span></th>
                                <th>Y.S.<span class="unit">(N/mm²)</span></th>
                                <th>% EL<span class="unit">Elongation</span></th>
                                <th>% RA</th>
                                <th>Impact Value<span class="unit">(J)</span></th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr>
                                <td class="row-label">Min</td>
                                <td>{{ $minimum('ts') }}</td>
                                <td>{{ $minimum('ys') }}</td>
                                <td>{{ $minimum('el') }}</td>
                                <td>—</td>
                                <td>—</td>
                            </tr>

                            <tr>
                                <td class="row-label">Max</td>
                                <td>{{ $maximum('ts') }}</td>
                                <td>{{ $maximum('ys') }}</td>
                                <td>{{ $maximum('el') }}</td>
                                <td>—</td>
                                <td>—</td>
                            </tr>

                            <tr class="actual-row">
                                <td class="row-label">Actual</td>
                                <td>{{ $showValue($actual('ts')) }}</td>
                                <td>{{ $showValue($actual('ys')) }}</td>
                                <td>{{ $showValue($actual('el')) }}</td>
                                <td>—</td>
                                <td>—</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- SECTION 3 + SECTION 4 --}}
            <div class="tc-grid equal">

                {{-- METALLOGRAPHIC CHARACTERISTICS --}}
                <div class="tc-section">
                    <div class="tc-section-title">
                        3. METALLOGRAPHIC CHARACTERISTICS
                    </div>

                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Grain Size</th>
                                <th>Decarb (mm)</th>
                                <th>A (Thin/Thick)</th>
                                <th>B (Thin/Thick)</th>
                                <th>C (Thin/Thick)</th>
                                <th>D (Thin/Thick)</th>
                                <th>Step Down Test</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr>
                                <td>{{ $gradeValue('grain_size') }}</td>
                                <td>{{ $gradeValue('decarb') }}</td>
                                <td>{{ $gradeValue('a_thin') }} / {{ $gradeValue('a_thick') }}</td>
                                <td>{{ $gradeValue('b_thin') }} / {{ $gradeValue('b_thick') }}</td>
                                <td>{{ $gradeValue('c_thin') }} / {{ $gradeValue('c_thick') }}</td>
                                <td>{{ $gradeValue('d_thin') }} / {{ $gradeValue('d_thick') }}</td>
                                <td>{{ $gradeValue('step_down_test') }}</td>
                            </tr>

                            <tr class="actual-row">
                                <td>{{ $showValue($actual('grain_size')) }}</td>
                                <td>{{ $showValue($actual('decarb')) }}</td>
                                <td>{{ $thickThin('a') }}</td>
                                <td>{{ $thickThin('b') }}</td>
                                <td>{{ $thickThin('c') }}</td>
                                <td>{{ $thickThin('d') }}</td>
                                <td>{{ $testValue('step_down_test') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- NON DESTRUCTIVE TESTING --}}
                <div class="tc-section">
                    <div class="tc-section-title">
                        4. NON DESTRUCTIVE TESTING
                    </div>

                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th></th>
                                <th>Macro</th>
                                <th>Spark Test</th>
                                <th>Ultrasonic Test</th>
                                <th>Anti Mix Up Test</th>
                                <th>Color Code</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr>
                                <td class="row-label">Req</td>
                                <td>{{ $gradeValue('macro_test') }}</td>
                                <td>{{ $gradeValue('spark_test') === '1' ? 'OK' : $gradeValue('spark_test') }}</td>
                                <td>{{ $gradeValue('ultrasonic_test') === '1' ? 'OK' : $gradeValue('ultrasonic_test') }}</td>
                                <td>{{ $gradeValue('anti_mixup_test') === '1' ? 'OK' : $gradeValue('anti_mixup_test') }}</td>
                                <td>{{ $gradeValue('color_code') }}</td>
                            </tr>

                            <tr class="actual-row">
                                <td class="row-label">Actual</td>
                                <td>{{ $testValue('macro_test') }}</td>
                                <td>{{ $testValue('spark_test') }}</td>
                                <td>{{ $testValue('ultrasonic_test') }}</td>
                                <td>{{ $testValue('anti_mixup_test') }}</td>
                                <td>
                                    @if($grade && !empty($grade->color_code))
                                        <span class="tc-color"
                                              style="background:{{ $grade->color_code }};">
                                            &nbsp;
                                        </span>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- SECTION 5 + 6 + 7 --}}
            <div class="tc-grid bottom">

                {{-- GAS CONTENT --}}
                <div class="tc-section">
                    <div class="tc-section-title">
                        5. GAS CONTENT
                    </div>

                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Gas</th>
                                <th>Req</th>
                                <th>Actual</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr>
                                <td><b>H₂</b></td>
                                <td>{{ $range('h2') }}</td>
                                <td class="actual-row">{{ $showValue($actual('h2')) }}</td>
                            </tr>

                            <tr>
                                <td><b>O₂</b></td>
                                <td>{{ $range('o2') }}</td>
                                <td class="actual-row">{{ $showValue($actual('o2')) }}</td>
                            </tr>

                            <tr>
                                <td><b>N₂</b></td>
                                <td>{{ $range('n2') }}</td>
                                <td class="actual-row">{{ $showValue($actual('n2')) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- MICRO STRUCTURE --}}
                <div class="tc-section">
                    <div class="tc-section-title">
                        6. MICRO STRUCTURE
                    </div>

                    <div class="tc-micro-box">
                        <div class="tc-micro-label">
                            Actual
                        </div>

                        <div class="tc-micro-value">
                            {{ $showValue($actual('micro_structure')) }}
                        </div>
                    </div>
                </div>

                {{-- HARDNESS --}}
                <div class="tc-section">
                    <div class="tc-section-title">
                        7. HARDNESS
                    </div>

                    <table class="tc-table">
                        <thead>
                            <tr>
                                <th>Req</th>
                                <th>Actual</th>
                            </tr>
                        </thead>
                    </table>

                    <div class="tc-hardness-content">
                        <div>
                            {{ $gradeValue('hardness') }}
                        </div>

                        <div>
                            {{ $showValue($actual('hardness')) }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- NOTES AND SIGNATURES --}}
            <div class="tc-bottom">

                <div class="tc-notes">
                    <strong>Notes:</strong>

                    <ol style="margin:3px 0 0;padding-left:18px;">
                        <li>
                            This certificate confirms that the material has been tested and found in accordance with the above specifications.
                        </li>

                        <li>
                            The results are based on the samples tested and are not a guarantee for every piece.
                        </li>
                    </ol>
                </div>

                <div class="tc-signatures">
                    <div class="tc-signature">
                        <div class="tc-signature-line"></div>
                        Prepared By
                    </div>

                    <div class="tc-signature">
                        <div class="tc-signature-line"></div>
                        Checked By
                    </div>

                    <div class="tc-signature">
                        <div class="tc-signature-line"></div>
                        Authorized Signatory
                    </div>
                </div>
            </div>

            {{-- COMPANY FOOTER --}}
            <div class="tc-footer">
                {{ $branch->footer_text ?? $branch->company_name ?? '' }}
            </div>

        </div>
    </div>
</div>

@endsection
