
@extends('layouts.app')

@section('title', 'Lab Management | TTC Robotronics')

@section('content')

<div class="lab-page">

    {{-- Page Header --}}
    <div class="lab-page-header">
        <div>
            <div class="lab-breadcrumb">Dashboard / Quality Control</div>
            <h4>Laboratory Management</h4>
            <p>Manage laboratory inspections and actual test results.</p>
        </div>
        <div class="lab-header-icon">
            <i class="fas fa-microscope"></i>
        </div>
    </div>

    {{-- Listing --}}
    <div class="lab-card">

        <div class="lab-card-header">
            <div>
                <h5>Lab Management Records</h5>
                <span>Purchase orders and inspection details</span>
            </div>

            <div class="lab-total">
                <i class="fas fa-list-ul"></i>
                {{ count($unloaderData) }} Records
            </div>
        </div>

        <div class="table-responsive">
            <table class="table lab-list-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer / Order</th>
                        <th>Size</th>
                        <th>Grade</th>
                        <th>PO Qty</th>
                        <th>Received Qty</th>
                        <th>Order Price</th>
                        <th>Received Price</th>
                        <th>Type</th>
                        <th>Lab Test</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($unloaderData as $key => $item)
                        <tr>
                            <td class="text-muted">{{ $key + 1 }}</td>

                            <td>
                                <div class="customer-cell">
                                    <strong>{{ $item['customer_name'] ?? '-' }}</strong>
                                    <small>
                                        PO Item:
                                        {{ $item['purchase_order_item_id'] ?? '-' }}
                                    </small>
                                </div>
                            </td>

                            <td>{{ $item['size_name'] ?? '-' }}</td>

                            <td>
                                <span class="grade-badge">
                                    {{ $item['grade_name'] ?? '-' }}
                                </span>
                            </td>

                            <td>{{ number_format((float)($item['po_item_qty'] ?? 0), 2) }}</td>

                            <td class="received-qty">
                                {{ number_format((float)($item['received_qty'] ?? 0), 2) }}
                            </td>

                            <td>{{ number_format((float)($item['order_price'] ?? 0), 2) }}</td>

                            <td>{{ number_format((float)($item['received_price'] ?? 0), 2) }}</td>

                            <td>
                                @php $formlist = $item['formlist'] ?? null; @endphp

                                @if(is_array($formlist))
                                    {{ json_encode($formlist) }}
                                @elseif(is_string($formlist) && $formlist !== '')
                                    {{ $formlist }}
                                @else
                                    -
                                @endif
                            </td>

                            <td>
                                @if(($item['lab_test'] ?? '') == '1')
                                    <span class="status-badge status-yes">
                                        <i class="fas fa-check-circle"></i> Required
                                    </span>
                                @else
                                    <span class="status-badge status-no">
                                        Not Required
                                    </span>
                                @endif
                            </td>

                            <td class="text-center">
                                <button
                                    type="button"
                                    class="lab-view-btn"
                                    onclick="openLabDetails(this)"
                                    data-item="{{ json_encode($item, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}">
                                    <i class="fas fa-eye"></i>
                                    View Report
                                </button>
                                @if(!empty($item['initial_lab_id']))
                                    <a href="{{ route('lab.finished.index', $item['initial_lab_id']) }}" class="btn btn-sm btn-success">
                                        <i class="fas fa-vial"></i> Final Lab
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11">
                                <div class="lab-empty">
                                    <i class="fas fa-flask"></i>
                                    <h5>No Records Found</h5>
                                    <p>There are currently no laboratory records.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>


{{-- Drawer Overlay --}}
<div id="labOverlay" class="lab-overlay" onclick="closeLabDetails()"></div>


{{-- Right Drawer --}}
<div id="labDrawer" class="lab-drawer">

    <div class="drawer-header">
        <div class="drawer-title">
            <div class="drawer-icon">
                <i class="fas fa-microscope"></i>
            </div>

            <div>
                <h5>Laboratory Test Report</h5>
                <p>Inspection and quality verification</p>
            </div>
        </div>

        <button type="button" class="drawer-close"
            onclick="closeLabDetails()">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="drawer-content">

        <input type="hidden" id="lab_csrf_token"
            value="{{ csrf_token() }}">

        {{-- Order Summary --}}
        <div class="report-heading">
            <div>
                <span class="report-overline">INSPECTION DETAILS</span>
                <h5>Order Information</h5>
            </div>
            <span class="report-icon"><i class="fas fa-file-invoice"></i></span>
        </div>

        <div class="order-summary">

            <div class="summary-item">
                <span>Order No.</span>
                <strong id="labOrderNo">-</strong>
            </div>

            <div class="summary-item">
                <span>Nominal Size</span>
                <strong id="labSize">-</strong>
            </div>

            <div class="summary-item">
                <span>Grade</span>
                <strong id="labGrade">-</strong>
            </div>

            <div class="summary-item">
                <span>Quantity (MT)</span>
                <strong id="labQty">-</strong>
            </div>

            <div class="summary-item summary-remarks">
                <span>Remarks</span>
                <strong id="labRemarks">-</strong>
            </div>

        </div>

        {{-- Grade Sections --}}
        <div id="dynamicGradeSections"></div>

        {{-- Save --}}
        <div id="submitLabWrapper" class="save-wrapper">
            <div class="save-information">
                <i class="fas fa-info-circle"></i>
                Verify all actual values before saving.
            </div>

            <button type="button" id="submitLabBtn"
                onclick="submitLabDetails()">
                <i class="fas fa-save"></i>
                Save Actual Values
            </button>
        </div>

        {{-- Additional Details --}}
        <div class="report-heading additional-heading">
            <div>
                <span class="report-overline">REFERENCE INFORMATION</span>
                <h5>Additional Details</h5>
            </div>
            <span class="report-icon"><i class="fas fa-info-circle"></i></span>
        </div>

        <div class="additional-grid" id="additionalFields"></div>

    </div>
</div>


<style>

/* =========================================
   PAGE DESIGN
========================================= */

.lab-page {
    padding-bottom: 30px;
}

.lab-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: linear-gradient(120deg, #152b4a, #254d75);
    padding: 27px 30px;
    border-radius: 12px;
    color: #fff;
    margin-bottom: 24px;
}

.lab-breadcrumb {
    font-size: 12px;
    color: #b7cce0;
    margin-bottom: 8px;
}

.lab-page-header h4 {
    font-size: 23px;
    font-weight: 700;
    margin: 0 0 7px;
    color: #fff;
}

.lab-page-header p {
    font-size: 13px;
    color: #d0dce9;
    margin: 0;
}

.lab-header-icon {
    width: 65px;
    height: 65px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 15px;
    background: rgba(255,255,255,.13);
    font-size: 28px;
    color: #fff;
}


/* =========================================
   LISTING CARD
========================================= */

.lab-card {
    background: #fff;
    border-radius: 10px;
    border: 1px solid #e8edf3;
    box-shadow: 0 4px 18px rgba(25, 45, 70, .045);
    overflow: hidden;
}

.lab-card-header {
    padding: 21px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #edf0f4;
}

.lab-card-header h5 {
    font-size: 16px;
    font-weight: 700;
    color: #26374b;
    margin: 0 0 5px;
}

.lab-card-header span {
    font-size: 12px;
    color: #8290a0;
}

.lab-total {
    padding: 8px 13px;
    background: #edf4fc;
    color: #2865a3;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

.lab-total i {
    margin-right: 5px;
}

.lab-list-table {
    margin: 0;
    font-size: 12px;
    white-space: nowrap;
}

.lab-list-table thead th {
    background: #f7f9fc;
    color: #536174;
    font-weight: 700;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .35px;
    padding: 15px 12px;
    border-bottom: 1px solid #e8edf3;
    border-top: 0;
}

.lab-list-table tbody td {
    padding: 14px 12px;
    vertical-align: middle;
    color: #435166;
    border-color: #edf0f4;
}

.lab-list-table tbody tr:hover {
    background: #f8fbff;
}

.customer-cell strong {
    display: block;
    color: #25364b;
    font-size: 12px;
}

.customer-cell small {
    display: block;
    color: #8995a5;
    font-size: 10px;
    margin-top: 4px;
}

.grade-badge {
    background: #edf3fb;
    color: #315e91;
    padding: 5px 9px;
    border-radius: 5px;
    font-weight: 600;
}

.received-qty {
    font-weight: 700;
    color: #18875c !important;
}

.status-badge {
    padding: 6px 9px;
    border-radius: 5px;
    font-size: 10px;
    font-weight: 700;
}

.status-yes {
    color: #16825a;
    background: #e9f8f0;
}

.status-no {
    color: #8b6a2b;
    background: #fff5df;
}

.lab-view-btn {
    border: 0;
    background: #edf4ff;
    color: #2563a6;
    border-radius: 6px;
    padding: 8px 12px;
    font-size: 11px;
    font-weight: 700;
    transition: .2s;
}

.lab-view-btn:hover {
    background: #2563a6;
    color: #fff;
}

.lab-empty {
    text-align: center;
    padding: 50px 15px;
    color: #8391a1;
}

.lab-empty i {
    font-size: 35px;
    margin-bottom: 12px;
}

.lab-empty h5 {
    color: #334155;
}


/* =========================================
   DRAWER
========================================= */

.lab-overlay {
    position: fixed;
    inset: 0;
    z-index: 9998;
    background: rgba(12, 25, 42, .55);
    opacity: 0;
    visibility: hidden;
    transition: .3s;
    backdrop-filter: blur(2px);
}

.lab-overlay.active {
    opacity: 1;
    visibility: visible;
}

.lab-drawer {
    position: fixed;
    top: 0;
    right: 0;
    width: min(1120px, 96vw);
    height: 100vh;
    background: #f4f7fb;
    z-index: 9999;
    transform: translateX(100%);
    transition: transform .3s ease;
    display: flex;
    flex-direction: column;
    box-shadow: -10px 0 40px rgba(0,0,0,.15);
}

.lab-drawer.active {
    transform: translateX(0);
}

.drawer-header {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 17px 25px;
    background: #fff;
    border-bottom: 1px solid #e8edf3;
}

.drawer-title {
    display: flex;
    align-items: center;
    gap: 13px;
}

.drawer-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    background: #eaf2fc;
    color: #2867a7;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
}

.drawer-title h5 {
    margin: 0 0 4px;
    font-size: 16px;
    font-weight: 700;
    color: #24364b;
}

.drawer-title p {
    margin: 0;
    color: #8995a4;
    font-size: 11px;
}

.drawer-close {
    width: 36px;
    height: 36px;
    border: 0;
    border-radius: 8px;
    color: #65748a;
    background: #f0f3f7;
    font-size: 16px;
    cursor: pointer;
}

.drawer-close:hover {
    background: #feecec;
    color: #dc3545;
}

.drawer-content {
    flex: 1;
    overflow-y: auto;
    padding: 24px;
}


/* =========================================
   SECTION HEADINGS
========================================= */

.report-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 0 0 13px;
}

.report-overline {
    display: block;
    color: #8b9aab;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 1.1px;
    margin-bottom: 5px;
}

.report-heading h5 {
    font-size: 16px;
    font-weight: 700;
    color: #293b50;
    margin: 0;
}

.report-icon {
    width: 35px;
    height: 35px;
    border-radius: 8px;
    background: #e9f1fb;
    color: #326ba7;
    display: flex;
    justify-content: center;
    align-items: center;
}


/* =========================================
   ORDER SUMMARY
========================================= */

.order-summary {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    margin-bottom: 25px;
}

.summary-item {
    padding: 13px;
    border-radius: 8px;
    background: #fff;
    border: 1px solid #e7edf4;
    min-width: 0;
}

.summary-item span {
    display: block;
    font-size: 10px;
    color: #8996a6;
    margin-bottom: 7px;
}

.summary-item strong {
    display: block;
    font-size: 13px;
    color: #293b50;
    overflow-wrap: anywhere;
}

.summary-remarks {
    grid-column: span 4;
}


/* =========================================
   GRADE SECTIONS
========================================= */

.lab-grade-section {
    background: #fff;
    border: 1px solid #e6ebf2;
    border-radius: 9px;
    margin-bottom: 17px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(30,50,80,.025);
}

.grade-section-header {
    padding: 14px 17px;
    display: flex;
    align-items: center;
    gap: 11px;
    border-bottom: 1px solid #edf0f4;
    background: #fff;
}

.grade-section-icon {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: #edf4fc;
    color: #2e69a8;
    display: flex;
    align-items: center;
    justify-content: center;
}

.grade-section-header h6 {
    margin: 0;
    color: #2b3d52;
    font-size: 13px;
    font-weight: 700;
}

.grade-section-header small {
    display: block;
    font-size: 10px;
    color: #98a2af;
    margin-top: 3px;
}

.grade-section-body {
    padding: 17px;
}

.lab-grade-section .row {
    row-gap: 15px;
}

.lab-field label {
    display: block;
    color: #526176;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 7px;
}

.spec-group {
    display: flex;
    gap: 5px;
    margin-bottom: 7px;
}

.spec-group input {
    width: 50%;
    min-width: 0;
}

.lab-field input,
.lab-field select {
    border: 1px solid #e0e6ed;
    border-radius: 5px;
    background: #f8fafc;
    height: 35px;
    padding: 6px 9px;
    font-size: 12px;
    color: #536174;
    width: 100%;
}

.lab-field input[readonly] {
    background: #f0f3f7;
    color: #758397;
    cursor: default;
}

.lab-field input.lab-actual-input {
    background: #fff;
    border: 1px solid #8eb6e7;
    color: #205c9a;
    font-weight: 700;
    text-align: center;
}

.lab-field input.lab-actual-input:focus {
    outline: none;
    border-color: #347cc3;
    box-shadow: 0 0 0 3px rgba(52,124,195,.12);
}

.lab-field input.lab-actual-input:read-only {
    background: #eaf7ef;
    border-color: #c5e7d1;
    color: #198754;
    cursor: not-allowed;
}

.actual-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: #2868a7;
    font-size: 9px;
    font-weight: 700;
    margin-bottom: 5px;
    text-transform: uppercase;
    letter-spacing: .5px;
}

.actual-label i {
    color: #198754;
}

.lab-subheading {
    font-size: 11px;
    color: #385b7e;
    font-weight: 700;
    background: #f1f6fc;
    padding: 9px 11px;
    border-radius: 5px;
    margin-bottom: 13px;
}

.lab-switch {
    display: flex;
    align-items: center;
    justify-content: space-between;
    border: 1px solid #e7edf3;
    background: #f9fbfd;
    padding: 12px;
    border-radius: 7px;
    height: 100%;
}

.lab-switch span {
    color: #526176;
    font-size: 11px;
    font-weight: 600;
}

.lab-switch input {
    width: 17px;
    height: 17px;
    accent-color: #2568a9;
    cursor: pointer;
}


/* =========================================
   SAVE BUTTON
========================================= */

.save-wrapper {
    background: #fff;
    padding: 16px;
    border: 1px solid #e4eaf1;
    border-radius: 9px;
    margin: 22px 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.save-information {
    font-size: 11px;
    color: #78879a;
}

.save-information i {
    color: #3278ba;
    margin-right: 5px;
}

#submitLabBtn {
    background: #2469a8;
    color: #fff;
    border: 0;
    border-radius: 6px;
    padding: 11px 20px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

#submitLabBtn:hover {
    background: #194f83;
}

#submitLabBtn:disabled {
    opacity: .65;
    cursor: not-allowed;
}


/* =========================================
   ADDITIONAL DETAILS
========================================= */

.additional-heading {
    margin-top: 30px;
}

.additional-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 11px;
}

.additional-item {
    padding: 13px;
    background: #fff;
    border: 1px solid #e7edf3;
    border-radius: 7px;
    min-width: 0;
}

.additional-item span {
    display: block;
    color: #8a97a7;
    font-size: 10px;
    margin-bottom: 6px;
}

.additional-item strong {
    color: #35475d;
    font-size: 12px;
    display: block;
    overflow-wrap: anywhere;
}


/* =========================================
   RESPONSIVE
========================================= */

@media(max-width: 991px) {

    .order-summary {
        grid-template-columns: repeat(2, 1fr);
    }

    .summary-remarks {
        grid-column: span 2;
    }

    .additional-grid {
        grid-template-columns: repeat(2, 1fr);
    }

}

@media(max-width: 767px) {

    .lab-page-header {
        padding: 20px;
    }

    .lab-page-header h4 {
        font-size: 19px;
    }

    .lab-header-icon {
        width: 48px;
        height: 48px;
        font-size: 21px;
    }

    .lab-card-header {
        padding: 16px;
        gap: 10px;
    }

    .lab-drawer {
        width: 100%;
    }

    .drawer-header {
        padding: 13px 15px;
    }

    .drawer-content {
        padding: 14px;
    }

    .order-summary {
        gap: 7px;
    }

    .summary-item {
        padding: 10px;
    }

    .grade-section-body {
        padding: 12px;
    }

    .additional-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .save-wrapper {
        align-items: stretch;
        flex-direction: column;
    }

    #submitLabBtn {
        width: 100%;
    }

}

@media(max-width: 420px) {

    .additional-grid {
        grid-template-columns: 1fr;
    }

    .drawer-title h5 {
        font-size: 14px;
    }

}

</style>


<script>


let currentLabItem = null;

/* =========================================
   COMMON HELPERS
========================================= */

function safeText(value, fallback = '-') {
    if (value === null || value === undefined || value === '') {
        return fallback;
    }

    return String(value);
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);
}

function hasValue(value) {
    return value !== null &&
        value !== undefined &&
        String(value).trim() !== '';
}

/* =========================================
   LAB STAGE
========================================= */

function getLabStage(item) {

    const properties = item.grade_reactions || [];

    if (!properties.length) {
        return 'completed';
    }

    return properties.every(property =>
        hasValue(property.actual_value)
    ) ? 'completed' : 'actual';
}

/* =========================================
   DYNAMIC GRADE SECTIONS
========================================= */

function renderDynamicGradeSections(item) {

    const container = document.getElementById('dynamicGradeSections');

    if (!container) return;

    const reactions = item.grade_reactions || [];

    const sections = [
        {
            title: 'Chemical Composition',
            columns: ['Min', 'Max', 'Actual'],
            fields: [
                ['cval', 'Carbon (C)'],
                ['sival', 'Silicon (Si)'],
                ['mnval', 'Manganese (Mn)'],
                ['sval', 'Sulphur (S)'],
                ['pval', 'Phosphorus (P)'],
                ['alval', 'Aluminium (Al)'],
                ['nival', 'Nickel (Ni)'],
                ['bval', 'Boron (B)'],
                ['cuval', 'Copper (Cu)'],
                ['wval', 'Tungsten (W)'],
                ['crval', 'Chromium (Cr)'],
                ['vval', 'Vanadium (V)'],
                ['znval', 'Zinc (Zn)'],
                ['moval', 'Molybdenum (Mo)'],
                ['tival', 'Titanium (Ti)'],
                ['feval', 'Iron (Fe)']
            ]
        },
        {
            title: 'Mechanical Properties',
            columns: ['Min', 'Max', 'Actual'],
            fields: [
                ['ts', 'Tensile Strength (TS)'],
                ['ys', 'Yield Strength (YS)'],
                ['el', 'Elongation (EL)'],
                ['hardness', 'Hardness']
            ]
        },
        {
            title: 'Metallographic Characteristics',
            columns: ['Required', 'Actual'],
            fields: [
                ['a_thick', 'Inclusion Rating A - Thick'],
                ['a_thin', 'Inclusion Rating A - Thin'],
                ['b_thick', 'Inclusion Rating B - Thick'],
                ['b_thin', 'Inclusion Rating B - Thin'],
                ['c_thick', 'Inclusion Rating C - Thick'],
                ['c_thin', 'Inclusion Rating C - Thin'],
                ['d_thick', 'Inclusion Rating D - Thick'],
                ['d_thin', 'Inclusion Rating D - Thin'],
                ['decarb', 'Decarburization'],
                ['grain_size', 'Grain Size'],
                ['micro_structure', 'Micro Structure']
            ]
        },
        {
            title: 'Gas Content',
            columns: ['Required', 'Actual'],
            fields: [
                ['h2', 'Hydrogen (H2)'],
                ['o2', 'Oxygen (O2)'],
                ['n2', 'Nitrogen (N2)']
            ]
        },
        {
            title: 'Macro / Step Down Test',
            columns: ['Required', 'Actual'],
            fields: [
                ['macro_test', 'Macro Test'],
                ['step_down_test', 'Step Down Test']
            ]
        },
        {
            title: 'Non Destructive Testing (NDT)',
            columns: ['Required', 'Actual'],
            fields: [
                ['spark_test', 'Spark Test'],
                ['ultrasonic_test', 'Ultrasonic Test'],
                ['anti_mixup_test', 'Anti Mix Up Test'],
                ['color_code', 'Color Code']
            ]
        }
    ];

    const yesNoFields = [
        'spark_test',
        'ultrasonic_test',
        'anti_mixup_test'
    ];

    function findReaction(key) {

        return reactions.find(r =>
            String(r.property_key) === String(key)
        ) || null;
    }

    function requiredValue(key, reaction) {

        const value = reaction.min_value ?? '';

        if (yesNoFields.includes(key)) {
            return String(value) === '1' ? 'Yes' : 'No';
        }

        return value;
    }

    function inputValue(key, reaction) {

        const value = reaction.actual_value ?? '';

        const isCompleted = hasValue(value);

        return `
            <input
                type="text"
                class="form-control lab-actual-input"
                name="${escapeHtml(key)}_actual"
                data-property-key="${escapeHtml(reaction.property_key)}"
                data-property-name="${escapeHtml(reaction.property_name ?? '')}"
                data-unit="${escapeHtml(reaction.unit ?? '')}"
                data-min-value="${escapeHtml(reaction.min_value ?? '')}"
                data-max-value="${escapeHtml(reaction.max_value ?? '')}"
                value="${escapeHtml(value)}"
                placeholder="Enter actual value"
                ${isCompleted ? 'readonly' : ''}
                required
            >
        `;
    }

    let html = `
        <div class="old-lab-design">

            <div class="lab-workorder-heading">
                <h5>Laboratory Test Details</h5>
            </div>
    `;

    sections.forEach(section => {

        html += `
            <div class="lab-reference-section">

                <div class="lab-reference-title">
                    ${escapeHtml(section.title)}
                </div>

                <div class="table-responsive">

                    <table class="table table-bordered lab-reference-table">

                        <thead>
                            <tr>
                                <th>Parameter</th>
                                ${section.columns.map(col =>
                                    `<th>${escapeHtml(col)}</th>`
                                ).join('')}
                            </tr>
                        </thead>

                        <tbody>
        `;

        section.fields.forEach(([key, label]) => {

            const reaction = findReaction(key);

            // Skip properties not available for this grade.
            if (!reaction) return;

            const hasMinMax = section.columns.includes('Min');

            html += `
                <tr>
                    <td class="lab-parameter">
                        ${escapeHtml(label)}
                    </td>
            `;

            if (hasMinMax) {

                html += `
                    <td>${escapeHtml(reaction.min_value ?? '')}</td>
                    <td>${escapeHtml(reaction.max_value ?? '')}</td>
                `;

            } else {

                html += `
                    <td class="required-value">
                        ${escapeHtml(requiredValue(key, reaction))}
                    </td>
                `;
            }

            html += `
                    <td>
                        ${inputValue(key, reaction)}
                    </td>
                </tr>
            `;

        });

        html += `
                        </tbody>
                    </table>

                </div>
            </div>
        `;

    });

    // Additional Details
    const colorReaction = findReaction('color_code');

    const gradeColor = /^#[0-9A-Fa-f]{6}$/.test(
        String(colorReaction?.min_value ?? '')
    )
        ? colorReaction.min_value
        : '#000000';

    html += `
        <div class="lab-reference-section">

            <div class="lab-reference-title">
                Additional Details
            </div>

            <div class="row">

                <div class="col-md-6 mb-3">

                    <label>Hardness Type</label>

                    <select class="form-control" name="hardness_type">
                        <option value="BHN">BHN</option>
                        <option value="HRC">HRC</option>
                    </select>

                </div>

                <div class="col-md-6 mb-3">

                    <label>Color Code</label>

                    <div class="d-flex align-items-center color-picker-group">

                        <input
                            type="color"
                            class="form-control form-control-color"
                            name="color_code_final"
                            value="${gradeColor}"
                        >

                        <input
                            type="text"
                            class="form-control"
                            name="color_code_text"
                            value="${gradeColor}"
                            placeholder="#000000"
                        >

                    </div>

                </div>

            </div>

        </div>
    `;

    html += `</div>`;

    container.innerHTML = html;

    // Color synchronization
    const colorPicker = container.querySelector(
        '[name="color_code_final"]'
    );

    const colorText = container.querySelector(
        '[name="color_code_text"]'
    );

    if (colorPicker && colorText) {

        colorPicker.addEventListener('input', function () {
            colorText.value = this.value;
        });

        colorText.addEventListener('input', function () {

            if (/^#[0-9A-Fa-f]{6}$/.test(this.value)) {
                colorPicker.value = this.value;
            }

        });

    }

    updateSubmitButton(getLabStage(item));
}

/* =========================================
   SUBMIT BUTTON STATUS
========================================= */

function updateSubmitButton(stage) {

    const wrapper = document.getElementById('submitLabWrapper');

    if (wrapper) {
        wrapper.style.display = stage === 'actual' ? 'flex' : 'none';
    }
}

/* =========================================
   ADDITIONAL DETAILS
========================================= */

function renderAdditionalDetails(item) {

    const fields = [
        ['Customer', 'customer_name'],
        ['Purchase Order Item ID', 'purchase_order_item_id'],
        ['Production ID', 'production_id'],
<<<<<<< HEAD
        ['PO Item Qty', 'po_item_qty'],
        ['Received Qty', 'received_qty'],
        ['Total Received for PO Item', 'total_received_qty'],
        ['Total Sent for Production', 'total_production_sent_qty'],
=======
        ['PO Item Quantity', 'po_item_qty'],
        ['Received Quantity', 'received_qty'],
>>>>>>> ab5b9dc9c3c570bf8d709f9bd61f1a698d0c0331
        ['Order Price', 'order_price'],
        ['Received Price', 'received_price'],
        ['Furnace Heat No.', 'furnace_heat_no'],
        ['Generated Heat No.', 'generated_heat_no'],
        ['Type', 'formlist'],
        ['Lab Test', 'lab_test']
    ];

    document.getElementById('additionalFields').innerHTML =

        fields.map(([label, key]) => {

            let value = item[key];

            if (key === 'furnace_heat_no') {
                value = value ?? item.furnance_heat_no;
            }

            if (key === 'generated_heat_no') {
                value = value ?? item.genrated_heat_no;
            }

            if (
                key === 'formlist' &&
                typeof value === 'object' &&
                value !== null
            ) {
                value = JSON.stringify(value);
            }

            if (key === 'lab_test') {
                value = value == '1' ? 'Yes' : 'No';
            }

            return `
                <div class="additional-item">
                    <span>${escapeHtml(label)}</span>
                    <strong>${escapeHtml(safeText(value))}</strong>
                </div>
            `;

        }).join('');
}

/* =========================================
   OPEN DRAWER
========================================= */

function openLabDetails(button) {

    let item;

    try {

        item = JSON.parse(button.getAttribute('data-item'));

    } catch (error) {

        alert('Unable to load lab details.');
        return;
    }

    currentLabItem = item;

    document.getElementById('labOrderNo').textContent =
        safeText(item.order_no ?? item.purchase_order_item_id);

    document.getElementById('labSize').textContent =
        safeText(item.size_name);

    document.getElementById('labGrade').textContent =
        safeText(item.grade_name);

    document.getElementById('labQty').textContent =
        safeText(item.received_qty ?? item.po_item_qty);

    document.getElementById('labRemarks').textContent =
        safeText(item.item_remarks ?? item.remarks);

    renderDynamicGradeSections(item);

    renderAdditionalDetails(item);

    document.getElementById('labOverlay').classList.add('active');

    document.getElementById('labDrawer').classList.add('active');

    document.body.style.overflow = 'hidden';
}

/* =========================================
   CLOSE DRAWER
========================================= */

function closeLabDetails() {

    document.getElementById('labOverlay').classList.remove('active');

    document.getElementById('labDrawer').classList.remove('active');

    document.body.style.overflow = '';
}

/* =========================================
   UPDATE LISTING DATA
========================================= */

function updateListingData() {

    if (!currentLabItem) return;

    document.querySelectorAll(
        'button[onclick="openLabDetails(this)"]'
    ).forEach(button => {

        try {

            const rowItem = JSON.parse(
                button.getAttribute('data-item')
            );

            if (
                Number(rowItem.purchase_order_item_id) ===
                Number(currentLabItem.purchase_order_item_id)
            ) {

                rowItem.grade_reactions = currentLabItem.grade_reactions;

                button.setAttribute(
                    'data-item',
                    JSON.stringify(rowItem)
                );

            }

        } catch (error) {

            console.error(error);
        }

    });
}

/* =========================================
   SAVE ACTUAL VALUES
========================================= */

async function submitLabDetails() {

    if (!currentLabItem) {

        alert('Please select a purchase order first.');
        return;
    }

    if (getLabStage(currentLabItem) !== 'actual') {

        alert('All actual values are already saved.');
        return;
    }

    const inputs = document.querySelectorAll(
        '#dynamicGradeSections .lab-actual-input:not([readonly])'
    );

    const values = [];

    // Validate and collect all actual values.
    for (const input of inputs) {

        const actualValue = input.value.trim();

        if (actualValue === '') {

            alert('Please enter all actual values.');

            input.focus();

            return;
        }

        const propertyKey = input.dataset.propertyKey;

        if (!propertyKey) {

            alert('Property key is missing.');

            input.focus();

            return;
        }

        values.push({

            property_key: propertyKey,

            property_name: input.dataset.propertyName || '',

            unit: input.dataset.unit || '',

            min_value: input.dataset.minValue || '',

            max_value: input.dataset.maxValue || '',

            actual_value: actualValue

        });

    }

    if (!values.length) {

        alert('No editable properties found.');
        return;
    }

    const button = document.getElementById('submitLabBtn');

    const originalHtml = button.innerHTML;

    button.disabled = true;

    button.innerHTML = `
        <i class="fas fa-spinner fa-spin"></i>
        Saving...
    `;

    try {

        const response = await fetch(
            @json(route('lab-results.store')),
            {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.getElementById('lab_csrf_token').value
                },

                body: JSON.stringify({

                    stage: 'actual',

                    purchase_order_item_id: Number(
                        currentLabItem.purchase_order_item_id
                    ),

                    formlist: currentLabItem.formlist ?? '',

                    values: values

                })
            }
        );

        const result = await response.json();

        if (!response.ok) {

            if (result.errors) {

                throw new Error(
                    Object.values(result.errors).flat().join('\n')
                );
            }

            throw new Error(
                result.message || 'Unable to save actual values.'
            );
        }

        // Update local grade reaction values.
        values.forEach(saved => {

            const property = (
                currentLabItem.grade_reactions || []
            ).find(p =>
                String(p.property_key) === String(saved.property_key)
            );

            if (property) {

                property.actual_value = saved.actual_value;

            }

        });

        // Refresh listing and drawer.
        updateListingData();

        renderDynamicGradeSections(currentLabItem);

        alert(result.message || 'Actual values saved successfully.');

    } catch (error) {

        alert(error.message || 'Something went wrong.');

    } finally {

        button.disabled = false;

        button.innerHTML = originalHtml;
    }
}

/* =========================================
   ESC KEY
========================================= */

document.addEventListener('keydown', function(event) {

    if (event.key === 'Escape') {
        closeLabDetails();
    }

});

</script>

@endsection
