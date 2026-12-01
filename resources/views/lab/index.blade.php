
@extends('layouts.app')

@section('title', 'Manage Lab Management | TTC Robotronics')

@section('content')

<div class="page-header">
    <div class="page-header__inner">
        <div class="page-header__content">
            <div class="page-header__title">
                <h6>Manage Lab Management</h6>
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header">
        <h5 class="mb-0">Lab Management Listing</h5>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Purchase Order ID</th>
                        <th>Size</th>
                        <th>Grade</th>
                        <th>PO Item Qty</th>
                        <th>Received Qty</th>
                        <th>Order Price</th>
                        <th>Received Price</th>
                        <th>Type</th>
                        <th>Lab Test</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($unloaderData as $key => $item)
                        <tr>
                            <td>{{ $key + 1 }}</td>
                            <td>{{ $item['customer_name'] ?? '-' }}</td>
                            <td>{{ $item['purchase_order_item_id'] ?? '-' }}</td>
                            <td>{{ $item['size_name'] ?? '-' }}</td>
                            <td>{{ $item['grade_name'] ?? '-' }}</td>

                            <td>
                                {{ number_format((float)($item['po_item_qty'] ?? 0), 2) }}
                            </td>

                            <td>
                                {{ number_format((float)($item['received_qty'] ?? 0), 2) }}
                            </td>

                            <td>
                                {{ number_format((float)($item['order_price'] ?? 0), 2) }}
                            </td>

                            <td>
                                {{ number_format((float)($item['received_price'] ?? 0), 2) }}
                            </td>

                            <td>
                                @php
                                    $formlist = $item['formlist'] ?? null;
                                @endphp

                                @if(is_array($formlist))
                                    {{ json_encode($formlist) }}
                                @elseif(is_string($formlist) && $formlist !== '')
                                    {{ $formlist }}
                                @else
                                    -
                                @endif

                                <input
                                    type="hidden"
                                    name="formlist"
                                    value="{{ is_array($formlist) ? json_encode($formlist) : $formlist }}"
                                >
                            </td>

                            <td>
                                @if(($item['lab_test'] ?? '') == '1')
                                    <span class="badge bg-success">Yes</span>
                                @else
                                    <span class="badge bg-warning text-dark">No</span>
                                @endif
                            </td>

                            <td>
                                <button
                                    type="button"
                                    class="btn btn-sm btn-primary"
                                    onclick="openLabDetails(this)"
                                    data-item="{{ json_encode($item, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                @if(($item['finished_lab_available'] ?? false) && !empty($item['initial_lab_id']))
                                    <a
                                        href="{{ route('lab.finished.index', $item['initial_lab_id']) }}"
                                        class="btn btn-sm btn-success">
                                        <i class="fas fa-vial me-1"></i> Finished Lab
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center">
                                No lab management records found.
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

{{-- Right Side Drawer --}}
<div id="labDrawer" class="lab-drawer">

    <div class="lab-header">
        <div>
            <h5 class="mb-1">Lab Test Report</h5>
            <small class="text-muted">
                Laboratory Inspection Details
            </small>
        </div>

        <button
            type="button"
            class="lab-close"
            onclick="closeLabDetails()"
            aria-label="Close">
            &times;
        </button>
    </div>

    <div class="lab-body">

        <input
            type="hidden"
            id="lab_csrf_token"
            value="{{ csrf_token() }}">

        {{-- Order Information --}}
        <div class="table-responsive mb-4">
            <table class="table table-bordered text-center align-middle lab-order-table">
                <thead>
                    <tr>
                        <th>Order No. &amp; Date</th>
                        <th>Section (Nominal Size)</th>
                        <th>Grade</th>
                        <th>Qty (MT)</th>
                        <th>Remarks</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td id="labOrderNo">-</td>
                        <td id="labSize">-</td>
                        <td id="labGrade">-</td>
                        <td id="labQty">-</td>
                        <td id="labRemarks">-</td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Dynamic Grade Properties --}}
        <div id="dynamicGradeSections"></div>

        {{-- Submit Button --}}
        <div class="text-end mt-4 mb-3" id="submitLabWrapper">
            <button
                type="button"
                id="submitLabBtn"
                class="btn btn-primary px-4"
                onclick="submitLabDetails()">
                <i class="fas fa-save me-1"></i>
                Save Actual Values
            </button>
        </div>

        {{-- Additional Details --}}
        <div class="lab-section-title mt-4">
            Additional Details
        </div>

        <div class="row g-3 mt-1" id="additionalFields"></div>

    </div>
</div>

<style>
    .lab-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.38);
        z-index: 9998;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.3s ease, visibility 0.3s ease;
    }

    .lab-overlay.active {
        opacity: 1;
        visibility: visible;
    }

    .lab-drawer {
        position: fixed;
        top: 0;
        right: 0;
        width: min(1150px, 95vw);
        height: 100vh;
        background: #f1f5f7;
        z-index: 9999;
        transform: translateX(100%);
        transition: transform 0.3s ease;
        display: flex;
        flex-direction: column;
        box-shadow: -5px 0 25px rgba(0, 0, 0, 0.2);
    }

    .lab-drawer.active {
        transform: translateX(0);
    }

    .lab-header {
        flex-shrink: 0;
        padding: 18px 24px;
        background: #fff;
        border-bottom: 1px solid #ddd;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .lab-header h5 {
        font-size: 19px;
        font-weight: 600;
        color: #263445;
    }

    .lab-close {
        width: 36px;
        height: 36px;
        border: 0;
        border-radius: 50%;
        font-size: 28px;
        line-height: 1;
        background: #eee;
        color: #333;
        cursor: pointer;
    }

    .lab-close:hover {
        background: #ddd;
    }

    .lab-body {
        padding: 22px;
        overflow-y: auto;
        flex: 1;
    }

    .lab-order-table {
        background: #fff;
        margin-bottom: 0;
        font-size: 13px;
    }

    .lab-order-table thead th {
        background: #d0d0d0;
        color: #222;
        white-space: nowrap;
    }

    .lab-order-table tbody td {
        background: #f8fafb;
        overflow-wrap: anywhere;
    }

    .lab-section-title {
        background: #fff;
        padding: 12px 14px;
        font-size: 17px;
        font-weight: 500;
        color: #202832;
        border-left: 3px solid #0d6efd;
    }

    .lab-property {
        margin-bottom: 4px;
    }

    .lab-property-label {
        font-size: 13px;
        font-weight: 500;
        color: #303b47;
        margin-bottom: 8px;
    }

    /* Only Min, Max and Actual */
    .lab-property-values {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        background: #e3e7ea;
        min-height: 42px;
    }

    .lab-property-values span {
        min-width: 0;
        padding: 10px 5px;
        font-size: 12px;
        color: #596572;
        border-right: 1px solid #d3d8dc;
        overflow-wrap: anywhere;
        text-align: center;
    }

    .lab-property-values span:last-child {
        border-right: none;
    }

    .lab-property-values span small {
        display: block;
        margin-bottom: 4px;
        color: #687582;
        font-size: 10px;
    }

    .lab-property-values span strong {
        display: block;
    }

    .lab-property-values.lab-property-values--special {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .lab-actual-input {
        width: 100%;
        min-width: 0;
        padding: 5px 3px;
        font-size: 12px;
        text-align: center;
        border: 1px solid #ced4da;
        border-radius: 3px;
        background: #fff;
    }

    .lab-actual-input:read-only {
        background: #e9ecef;
        color: #198754;
        font-weight: 600;
        cursor: not-allowed;
    }

    .lab-actual-input:focus {
        border-color: #86b7fe;
        outline: 0;
        box-shadow: 0 0 0 2px rgba(13, 110, 253, 0.15);
    }

    .lab-color-control {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .lab-color-toggle {
        display: flex;
        align-items: center;
        gap: 4px;
        margin: 0;
        font-size: 11px;
        white-space: nowrap;
    }

    .lab-color-picker {
        width: 42px;
        height: 32px;
        flex: 0 0 42px;
        padding: 2px;
        cursor: pointer;
    }

    .lab-color-code {
        font-size: 11px;
        color: #596572;
    }

    .lab-info-box {
        padding: 12px;
        background: #fff;
        border: 1px solid #e0e5e9;
        border-radius: 4px;
        height: 100%;
        overflow-wrap: anywhere;
    }

    .lab-info-box small {
        display: block;
        color: #687582;
        margin-bottom: 6px;
    }

    .lab-info-box strong {
        color: #263445;
    }

    @media (max-width: 767px) {
        .lab-drawer {
            width: 100%;
        }

        .lab-body {
            padding: 12px;
        }

        .lab-header {
            padding: 14px;
        }

        .lab-order-table {
            min-width: 700px;
        }

        .lab-property-values {
            grid-template-columns: repeat(3, minmax(65px, 1fr));
        }
    }
</style>

<script>
let currentLabItem = null;

/*
|--------------------------------------------------------------------------
| Common Functions
|--------------------------------------------------------------------------
*/

function safeText(value, fallback = '-') {
    if (value === null || value === undefined || value === '') {
        return fallback;
    }

    return String(value);
}

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    }[char]));
}

function hasValue(value) {
    return value !== null &&
        value !== undefined &&
        String(value).trim() !== '';
}

/*
|--------------------------------------------------------------------------
| Determine Current Stage - Actual Only
|--------------------------------------------------------------------------
*/

function getLabStage(item) {
    return item.actual_submitted ? 'completed' : 'actual';
}

function updateLabListingItem(item) {
    document.querySelectorAll(
        'button[onclick="openLabDetails(this)"]'
    ).forEach(rowButton => {
        try {
            const rowItem = JSON.parse(rowButton.getAttribute('data-item'));

            if (
                Number(rowItem.purchase_order_item_id) ===
                Number(item.purchase_order_item_id)
            ) {
                rowItem.grade_reactions = item.grade_reactions;
                rowItem.actual_submitted = item.actual_submitted;
                rowButton.setAttribute('data-item', JSON.stringify(rowItem));
            }
        } catch (error) {
            // Ignore malformed listing data.
        }
    });
}

/*
|--------------------------------------------------------------------------
| Render Properties - Only Min, Max and Actual
|--------------------------------------------------------------------------
*/

function renderDynamicGradeSections(item) {
    const container = document.getElementById('dynamicGradeSections');

    const reactions = item.grade_reactions || [];
    const stage = getLabStage(item);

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

    if (!reactions.length) {
        container.innerHTML = `
            <div class="alert alert-warning">
                No grade properties found.
            </div>
        `;

        updateSubmitButton('completed');
        return;
    }

    const categories = {};

    reactions.forEach(property => {
        const categoryId = property.category_id ?? 'other';

        if (!categories[categoryId]) {
            categories[categoryId] = {
                name: property.category_name || 'Other',
                properties: []
            };
        }

        categories[categoryId].properties.push(property);
    });

    container.innerHTML = Object.values(categories).map(category => {

        const propertiesHtml = category.properties.map(property => {

            const actualSaved = hasValue(property.actual_value);
            const propertyKey = property.property_key;
            const isMacroOrStepDown = [
                'macro_test',
                'step_down_test'
            ].includes(propertyKey);
            const isYesNoTest = [
                'spark_test',
                'ultrasonic_test',
                'anti_mixup_test'
            ].includes(propertyKey);
            const isColorCode = propertyKey === 'color_code';
            const savedValue = String(property.actual_value ?? '').toLowerCase();
            const gradeModelValue =
                property.min_value === null || property.min_value === ''
                    ? 'null'
                    : property.min_value;
            const currentColor = String(
                actualSaved ? property.actual_value : (property.min_value ?? '')
            );
            const pickerColor = /^#[0-9a-f]{6}$/i.test(currentColor)
                ? currentColor
                : '#000000';

            let actualControl;

            if (isMacroOrStepDown) {
                actualControl = `
                    <textarea
                        class="lab-actual-input"
                        data-property-key="${escapeHtml(propertyKey)}"
                        rows="2"
                        maxlength="255"
                        ${actualSaved ? 'readonly' : ''}
                    >${escapeHtml(actualSaved ? property.actual_value : '')}</textarea>
                `;
            } else if (isYesNoTest) {
                const yesSelected = savedValue === 'yes' || savedValue === '1';
                const noSelected = savedValue === 'no' || savedValue === '0';

                actualControl = `
                    <select
                        class="lab-actual-input"
                        data-property-key="${escapeHtml(propertyKey)}"
                        ${actualSaved ? 'disabled' : ''}
                    >
                        <option value="">Select</option>
                        <option value="Yes" ${yesSelected ? 'selected' : ''}>Yes</option>
                        <option value="No" ${noSelected ? 'selected' : ''}>No</option>
                    </select>
                `;
            } else if (isColorCode) {
                actualControl = `
                    <div class="lab-color-control">
                        <label class="lab-color-toggle">
                            <input
                                type="checkbox"
                                class="lab-color-enabled"
                                ${actualSaved ? 'checked disabled' : ''}
                            >
                            <span>Set color</span>
                        </label>
                        <input
                            type="color"
                            class="lab-actual-input lab-color-picker"
                            data-property-key="${escapeHtml(propertyKey)}"
                            value="${escapeHtml(pickerColor)}"
                            disabled
                            aria-label="Actual color code"
                        >
                        <output class="lab-color-code">${escapeHtml(pickerColor.toUpperCase())}</output>
                    </div>
                `;
            } else {
                actualControl = `
                    <input
                        type="number"
                        class="lab-actual-input"
                        data-property-key="${escapeHtml(propertyKey)}"
                        value="${escapeHtml(actualSaved
                            ? property.actual_value
                            : ''
                        )}"
                        placeholder="Actual"
                        ${actualSaved ? 'readonly' : ''}
                    >
                `;
            }

            const propertyValues = isMacroOrStepDown || isYesNoTest || isColorCode
                ? `
                    <div class="lab-property-values lab-property-values--special">
                        <span>
                            <small>Grade</small>
                            <strong>${escapeHtml(gradeModelValue)}</strong>
                        </span>
                        <span>
                            <small>Actual Value</small>
                            ${actualControl}
                        </span>
                    </div>
                `
                : `
                    <div class="lab-property-values">
                        <span>
                            <small>Min</small>
                            <strong>${escapeHtml(safeText(property.min_value, 'Min'))}</strong>
                        </span>
                        <span>
                            <small>Max</small>
                            <strong>${escapeHtml(safeText(property.max_value, 'Max'))}</strong>
                        </span>
                        <span>
                            <small>Actual</small>
                            ${actualControl}
                        </span>
                    </div>
                `;

            return `
                <div class="col-12 col-sm-6 col-xl-3">

                    <div class="lab-property">

                        <div class="lab-property-label">
                            ${escapeHtml(property.property_name)}

                            ${property.unit
                                ? '(' + escapeHtml(property.unit) + ')'
                                : ''
                            }
                        </div>

                        ${propertyValues}

                    </div>

                </div>
            `;
        }).join('');

        return `
            <div class="lab-section-title mt-4">
                ${escapeHtml(category.name)}
            </div>

            <div class="row g-3 mt-1">
                ${propertiesHtml}
            </div>
        `;
    }).join('');

    updateSubmitButton(stage);
}

/*
|--------------------------------------------------------------------------
| Submit Button Status - Actual Only
|--------------------------------------------------------------------------
*/

function updateSubmitButton(stage) {
    const wrapper = document.getElementById('submitLabWrapper');
    const button = document.getElementById('submitLabBtn');

    if (stage === 'actual') {
        wrapper.style.display = 'block';
        button.style.display = 'inline-block';
        button.disabled = false;

        button.innerHTML = `
            <i class="fas fa-save me-1"></i>
            Save Actual Values
        `;
    } else {
        wrapper.style.display = 'none';
    }
}

/*
|--------------------------------------------------------------------------
| Additional Details
|--------------------------------------------------------------------------
*/

function renderAdditionalDetails(item) {
    const fields = [
        ['Customer', 'customer_name'],
        ['Purchase Order Item ID', 'purchase_order_item_id'],
        ['Production ID', 'production_id'],

        ['PO Item Quantity', 'po_item_qty'],
        ['Received Quantity', 'received_qty'],
        ['Total Received for PO Item', 'total_received_qty'],
        ['Material Sent for Production', 'production_used_qty'],

        ['PO Item Qty', 'po_item_qty'],
        ['Received Qty', 'received_qty'],

        ['Order Price', 'order_price'],
        ['Received Price', 'received_price'],
        ['Furnace Heat No.', 'furnance_heat_no'],
        ['Generated Heat No.', 'genrated_heat_no'],
        ['Type', 'formlist'],
        ['Lab Test', 'lab_test']
    ];

    document.getElementById('additionalFields').innerHTML =
        fields.map(([label, key]) => {

            let value = item[key];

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
                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="lab-info-box">
                        <small>${escapeHtml(label)}</small>
                        <strong>${escapeHtml(safeText(value))}</strong>
                    </div>
                </div>
            `;
        }).join('');
}

/*
|--------------------------------------------------------------------------
| Open Drawer
|--------------------------------------------------------------------------
*/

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
        safeText(item.item_remarks);

    renderDynamicGradeSections(item);
    renderAdditionalDetails(item);

    document.getElementById('labOverlay').classList.add('active');
    document.getElementById('labDrawer').classList.add('active');

    document.body.style.overflow = 'hidden';
}

/*
|--------------------------------------------------------------------------
| Close Drawer
|--------------------------------------------------------------------------
*/

function closeLabDetails() {
    document.getElementById('labOverlay').classList.remove('active');
    document.getElementById('labDrawer').classList.remove('active');

    document.body.style.overflow = '';
}

/*
|--------------------------------------------------------------------------
| Save Actual Values Only
|--------------------------------------------------------------------------
*/

async function submitLabDetails() {

    if (!currentLabItem) {
        alert('Please select a purchase order first.');
        return;
    }

    const stage = getLabStage(currentLabItem);

    if (stage !== 'actual') {
        alert('Actual values have already been submitted.');
        return;
    }

    const inputs = document.querySelectorAll(
        '#dynamicGradeSections .lab-actual-input:not([readonly]):not(:disabled)'
    );

    const values = [];

    for (const input of inputs) {

        const rawValue = input.value.trim();
        const propertyKey = input.dataset.propertyKey;

        if (rawValue === '') {
            continue;
        }

        if (input.type === 'number') {
            const value = Number(rawValue);

            if (!Number.isFinite(value) || value < 0) {
                alert('Please enter valid non-negative values.');
                input.focus();
                return;
            }
        }

        values.push({
            property_key: propertyKey,
            actual_value: rawValue
        });
    }

    if (!values.length) {
        alert('Enter at least one actual value before saving.');
        return;
    }

    const button = document.getElementById('submitLabBtn');
    const originalHtml = button.innerHTML;

    button.disabled = true;

    button.innerHTML = `
        <span class="spinner-border spinner-border-sm me-1"></span>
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
            if (response.status === 409 && result.actual_submitted === true) {
                currentLabItem.actual_submitted = true;
                renderDynamicGradeSections(currentLabItem);
                updateLabListingItem(currentLabItem);
            }

            if (response.status === 422 && result.errors) {
                throw new Error(
                    Object.values(result.errors).flat().join('\n')
                );
            }

            throw new Error(
                result.message || 'Unable to save actual values.'
            );
        }

        // Update local data after successful save
        values.forEach(saved => {

            const property = currentLabItem.grade_reactions.find(
                p => p.property_key === saved.property_key
            );

            if (property) {
                property.actual_value = saved.actual_value;
            }
        });

        currentLabItem.actual_submitted = result.actual_submitted === true;

        alert(
            result.message || 'Actual values saved successfully.'
        );

        // Re-render updated properties
        renderDynamicGradeSections(currentLabItem);
        updateLabListingItem(currentLabItem);

    } catch (error) {

        alert(
            error.message || 'Something went wrong.'
        );

    } finally {

        button.disabled = false;
        button.innerHTML = originalHtml;

    }
}

/*
|--------------------------------------------------------------------------
| Escape Key
|--------------------------------------------------------------------------
*/

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeLabDetails();
    }
});

document.addEventListener('input', function(event) {
    if (!event.target.matches('#dynamicGradeSections .lab-color-picker')) {
        return;
    }

    const colorCode = event.target.parentElement.querySelector('.lab-color-code');
    colorCode.textContent = event.target.value.toUpperCase();
});

document.addEventListener('change', function(event) {
    if (!event.target.matches('#dynamicGradeSections .lab-color-enabled')) {
        return;
    }

    const picker = event.target.parentElement.parentElement.querySelector('.lab-color-picker');
    picker.disabled = !event.target.checked;
});

</script>

@endsection
