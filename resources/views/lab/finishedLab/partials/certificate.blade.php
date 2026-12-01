<style>
    .tc-page,
    .tc-page * {
        box-sizing: border-box;
    }

    @page {
        size: A4 portrait;
        margin: 5mm;
    }

    .tc-page {
        width: 100%;
        min-height: calc(100vh - 8rem);
        margin: 0;
        padding: clamp(12px, 2vw, 28px);
        border: 1px solid #d5d9dd;
        box-shadow: 0 2px 12px rgba(20, 32, 45, .08);
        color: #202020;
        background: #fff;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 8px;
        line-height: 1.2;
    }

    .tc-page table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .tc-page th,
    .tc-page td {
        border: 1px solid #aeb3b7;
        padding: 3px 4px;
        vertical-align: middle;
        overflow-wrap: anywhere;
    }

    .tc-header {
        border: 0 !important;
        margin-bottom: 5px;
    }

    .tc-header td {
        border: 0;
        padding: 0 4px 4px;
    }

    .tc-logo {
        max-width: 27mm;
        max-height: 23mm;
        object-fit: contain;
    }

    .tc-company-name {
        margin: 0;
        font-size: 16px;
        font-weight: 500;
        letter-spacing: .3px;
        text-transform: uppercase;
    }

    .tc-company-details {
        margin: 3px 0 0;
        font-size: 8px;
        line-height: 1.5;
    }

    .tc-title {
        margin: 0 0 5px;
        color: #243f51;
        font-size: 9px;
        font-weight: 600;
        text-align: center;
    }

    .tc-label {
        font-weight: 600;
        text-align: center;
        white-space: normal;
    }

    .tc-value {
        text-align: center;
    }

    .tc-customer-name {
        font-size: 13px;
        font-weight: 500;
    }

    .tc-customer-address {
        font-size: 7px;
        text-align: center;
    }

    .tc-section-title {
        background: #f7f7f7;
        font-weight: 600;
        text-align: center;
        text-transform: uppercase;
    }

    .tc-center {
        text-align: center;
    }

    .tc-small {
        font-size: 7px;
    }

    .tc-section {
        margin-top: 6px;
        page-break-inside: avoid;
    }

    .tc-section td,
    .tc-section th {
        text-align: center;
    }

    .tc-signatures {
        margin-top: clamp(24px, 5vh, 60px);
    }

    .tc-signatures td {
        height: 15mm;
        vertical-align: bottom;
        text-align: center;
        font-weight: 600;
    }

    .tc-footer {
        border: 0 !important;
        margin-top: 3px;
    }

    .tc-footer td {
        border: 0;
        padding: 1px;
        text-align: center;
        font-size: 8px;
    }

    @media print {
        html,
        body {
            width: auto !important;
            min-width: 0 !important;
            height: auto !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }

        body.final-tc-printing {
            display: block !important;
            overflow: visible !important;
        }

        body.final-tc-printing > :not(#final-tc-print-root) {
            display: none !important;
        }

        #final-tc-print-root {
            display: block !important;
            position: static !important;
            width: 100% !important;
            height: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            overflow: visible !important;
            background: #fff !important;
        }

        #final-tc-print-root .tc-page {
            width: 100% !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            box-shadow: none !important;
            font-size: 6.5pt !important;
            line-height: 1.08 !important;
            page-break-after: auto !important;
            break-after: auto !important;
        }

        #final-tc-print-root .tc-page th,
        #final-tc-print-root .tc-page td {
            padding: 1.5px 2px !important;
        }

        #final-tc-print-root .tc-logo {
            max-width: 24mm;
            max-height: 19mm;
        }

        #final-tc-print-root .tc-company-name {
            font-size: 13pt !important;
        }

        #final-tc-print-root .tc-company-details {
            margin-top: 2px !important;
            font-size: 6.5pt !important;
            line-height: 1.2 !important;
        }

        #final-tc-print-root .tc-title {
            margin-bottom: 3px !important;
            font-size: 7.5pt !important;
        }

        #final-tc-print-root .tc-customer-name {
            font-size: 10pt !important;
        }

        #final-tc-print-root .tc-customer-address,
        #final-tc-print-root .tc-small {
            font-size: 6pt !important;
        }

        #final-tc-print-root .tc-section {
            margin-top: 3px !important;
            page-break-inside: avoid !important;
            break-inside: avoid-page !important;
        }

        #final-tc-print-root .tc-section tr,
        #final-tc-print-root .tc-signatures tr {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        #final-tc-print-root .tc-signatures {
            margin-top: 7mm !important;
            page-break-inside: avoid !important;
            break-inside: avoid-page !important;
        }

        #final-tc-print-root .tc-signatures td {
            height: 12mm !important;
        }

        #final-tc-print-root .tc-footer {
            margin-top: 2px !important;
        }

        #final-tc-print-root .tc-footer td {
            font-size: 6pt !important;
        }
    }
</style>

<div class="tc-page" id="final-test-certificate">
    <table class="tc-header">
        <tr>
            <td style="width: 25%; text-align: left;">
                @if($branchLogoUrl)
                    <img class="tc-logo" src="{{ $branchLogoUrl }}" alt="Company logo">
                @endif
            </td>
            <td style="width: 75%; text-align: right;">
                <h1 class="tc-company-name">{{ $branch?->company_name ?? 'Company Name' }}</h1>
                <p class="tc-company-details">
                    {{ $branch?->address ?? '' }}
                    @if($branch?->gst)
                        <br>GST: {{ $branch->gst }}
                    @endif
                    @if($branch?->pan)
                        &nbsp; | &nbsp; PAN: {{ $branch->pan }}
                    @endif
                    @if($branch?->phone)
                        <br>{{ $branch->phone }}
                    @endif
                    @if($branch?->email)
                        &nbsp; | &nbsp; {{ $branch->email }}
                    @endif
                    @if($branch?->website)
                        <br>{{ $branch->website }}
                    @endif
                </p>
            </td>
        </tr>
    </table>

    <div class="tc-title">TEST CERTIFICATE</div>

    <table>
        <colgroup>
            <col style="width: 12%">
            <col style="width: 22%">
            <col style="width: 12%">
            <col style="width: 18%">
            <col style="width: 12%">
            <col style="width: 24%">
        </colgroup>
        <tr>
            <td class="tc-label">CUSTOMER</td>
            <td colspan="3" class="tc-value tc-customer-name">{{ $customer?->company_name ?? '-' }}</td>
            <td class="tc-label">T.C. NO.</td>
            <td class="tc-value">{{ $certificateNumber }}</td>
        </tr>
        <tr>
            <td colspan="4" class="tc-customer-address">{{ $customerAddress ?: '-' }}</td>
            <td class="tc-label">DATED</td>
            <td class="tc-value">{{ $finishedLab->created_at?->format('d-m-Y H:i:s') ?? '-' }}</td>
        </tr>
        <tr>
            <td class="tc-label">P.O. NO. &amp; DATE</td>
            <td class="tc-value">
                {{ $workOrderProcess->purchaseOrder?->id ? 'PO-' . $workOrderProcess->purchaseOrder->id : '-' }}
                &nbsp; {{ $workOrderProcess->purchaseOrder?->created_at?->format('d-m-Y') ?? '' }}
            </td>
            <td class="tc-label">CUST. PO. NO.</td>
            <td class="tc-value">{{ $saleOrder?->customer_po_no ?? '-' }}</td>
            <td class="tc-label">INV. NO.</td>
            <td class="tc-value">{{ $invoice?->invoice_no ?? '-' }}</td>
        </tr>
        <tr>
            <td class="tc-label">S.O. NO. &amp; DATE</td>
            <td class="tc-value">
                {{ $saleOrder?->id ? 'SO-' . $saleOrder->id : '-' }}
                &nbsp; {{ $saleOrder?->created_at?->format('d-m-Y') ?? '' }}
            </td>
            <td class="tc-label">VEHICLE NO.</td>
            <td colspan="3" class="tc-value">{{ $workOrderProcess->vehicle?->truckno ?? '-' }}</td>
        </tr>
        <tr>
            <td class="tc-label">PRODUCT</td>
            <td colspan="2" class="tc-value">{{ $saleOrderItem->product?->product_name ?? '-' }}</td>
            <td class="tc-label">MFG. ROUTE</td>
            <td colspan="2" class="tc-value">{{ $staticCertificateValues['manufacturing_route'] }}</td>
        </tr>
        <tr>
            <td class="tc-label">TDC NO.</td>
            <td class="tc-value">{{ $staticCertificateValues['tdc_number'] }}</td>
            <td class="tc-label">SUPPLY CONDITIONS</td>
            <td colspan="3" class="tc-value">{{ $staticCertificateValues['supply_conditions'] }}</td>
        </tr>
        <tr>
            <td colspan="6" class="tc-section-title">ITEM DESCRIPTION</td>
        </tr>
        <tr>
            <td class="tc-label">HEAT NO.</td>
            <td class="tc-label">SIZE</td>
            <td class="tc-label">GRADE</td>
            <td class="tc-label">PCS</td>
            <td class="tc-label">QTY</td>
            <td class="tc-label">TOTAL BUNDLE</td>
        </tr>
        <tr>
            <td class="tc-value">{{ $workOrderProcess->heat_no ?? '-' }}</td>
            <td class="tc-value">{{ $workOrderProcess->fs_size ?: ($saleOrderItem->size?->size_name ?? $saleOrderItem->size_unit ?? '-') }}</td>
            <td class="tc-value">{{ $grade?->grade ?? '-' }}</td>
            <td class="tc-value">{{ $workOrderProcess->finished_pcs ?? '-' }}</td>
            <td class="tc-value">
                {{ _rz($finishedLab->finished_material_weight) }} {{ $quantityUnit }}
            </td>
            <td class="tc-value">
                @if($workOrderProcess->total_full_bundle_count !== null || $workOrderProcess->lose_bundle_count !== null)
                    {{ (int) ($workOrderProcess->total_full_bundle_count ?? 0) + (int) ($workOrderProcess->lose_bundle_count ?? 0) }}
                @else
                    -
                @endif
            </td>
        </tr>
    </table>

    <table class="tc-section">
        <tr>
            <td colspan="{{ max(2, $chemicalProperties->count() + 1) }}" class="tc-section-title">% CHEMICAL COMPOSITION</td>
        </tr>
        <tr>
            <th>SPEC</th>
            @forelse($chemicalProperties as $property)
                <th>{{ $property['name'] }}{{ $property['unit'] ? ' (' . $property['unit'] . ')' : '' }}</th>
            @empty
                <th colspan="16">No composition fields configured</th>
            @endforelse
        </tr>
        @foreach(['MIN' => 'minimum', 'MAX' => 'maximum', 'ACT' => 'actual', 'FINAL' => 'final'] as $label => $key)
            <tr>
                <td class="tc-label">{{ $label }}</td>
                @forelse($chemicalProperties as $property)
                    <td>{{ ($property[$key] ?? null) !== null && ($property[$key] ?? '') !== '' ? $property[$key] : '-' }}</td>
                @empty
                    <td colspan="16">-</td>
                @endforelse
            </tr>
        @endforeach
    </table>

    <table class="tc-section">
        <tr>
            <td colspan="{{ max(2, $mechanicalProperties->count() + 1) }}" class="tc-section-title">MECHANICAL PROPERTIES</td>
        </tr>
        <tr>
            <th>REQ.</th>
            @forelse($mechanicalProperties as $property)
                <th>{{ $property['name'] }}{{ $property['unit'] ? ' (' . $property['unit'] . ')' : '' }}</th>
            @empty
                <th>T.S. (N/MM2)</th><th>Y.S. (N/MM2)</th><th>% ELONGATION</th><th>% RA</th><th>IMPACT VALUE</th>
            @endforelse
        </tr>
        @foreach(['MIN' => 'minimum', 'MAX' => 'maximum', 'GRADE' => 'grade_value', 'ACT' => 'actual', 'FINAL' => 'final'] as $label => $key)
            <tr>
                <td class="tc-label">{{ $label }}</td>
                @forelse($mechanicalProperties as $property)
                    <td>{{ ($property[$key] ?? null) !== null && ($property[$key] ?? '') !== '' ? $property[$key] : '-' }}</td>
                @empty
                    <td>-</td><td>-</td><td>-</td><td>-</td><td>-</td>
                @endforelse
            </tr>
        @endforeach
    </table>

    <table class="tc-section">
        <tr><td colspan="{{ max(2, $metallographicProperties->count() + 1) }}" class="tc-section-title">METALLOGRAPHIC CHARACTERISTICS</td></tr>
        @if($metallographicProperties->isNotEmpty())
            <tr>
                <th>SPEC</th>
                @foreach($metallographicProperties as $property)
                    <th>{{ $property['name'] }}</th>
                @endforeach
            </tr>
            @foreach(['ACT' => 'actual', 'FINAL' => 'final'] as $label => $key)
                <tr>
                    <td class="tc-label">{{ $label }}</td>
                    @foreach($metallographicProperties as $property)
                        <td>{{ ($property[$key] ?? null) !== null && ($property[$key] ?? '') !== '' ? $property[$key] : '-' }}</td>
                    @endforeach
                </tr>
            @endforeach
        @else
            <tr>
                <th>GRAIN SIZE</th><th>DECARB (MM)</th><th colspan="2">A (THIN / THICK)</th>
                <th colspan="2">B (THIN / THICK)</th><th colspan="2">C (THIN / THICK)</th>
                <th colspan="2">STEP DOWN TEST</th>
            </tr>
            <tr><td colspan="10">-</td></tr>
            <tr><td colspan="10">{{ $staticCertificateValues['microstructure'] }}</td></tr>
        @endif
    </table>

    <table class="tc-section">
        <tr><td colspan="{{ max(2, $ndtProperties->count() + 1) }}" class="tc-section-title">NON DESTRUCTIVE TESTING</td></tr>
        @if($ndtProperties->isNotEmpty())
            <tr>
                <th>SPEC</th>
                @foreach($ndtProperties as $property)
                    <th>{{ $property['name'] }}</th>
                @endforeach
            </tr>
            @foreach(['ACT' => 'actual', 'FINAL' => 'final'] as $label => $key)
                <tr>
                    <td class="tc-label">{{ $label }}</td>
                    @foreach($ndtProperties as $property)
                        <td>{{ ($property[$key] ?? null) !== null && ($property[$key] ?? '') !== '' ? $property[$key] : '-' }}</td>
                    @endforeach
                </tr>
            @endforeach
        @else
            <tr><th>MACRO</th><th>SPARK TEST</th><th>ULTRASONIC TEST</th><th>ANTI MIX UP TEST</th><th>COLOR CODE</th></tr>
            <tr>
                <td>-</td>
                <td>{{ $staticCertificateValues['spark_test'] }}</td>
                <td>{{ $staticCertificateValues['ultrasonic_test'] }}</td>
                <td>{{ $staticCertificateValues['anti_mix_up_test'] }}</td>
                <td>-</td>
            </tr>
        @endif
    </table>

    <table class="tc-section">
        <tr>
            <td colspan="4" class="tc-section-title">GAS CONTENT</td>
            {{-- <td class="tc-section-title">MICRO STRUCTURE</td> --}}
            <td class="tc-section-title">HARDNESS</td>
        </tr>
        <tr>
            <th>GAS</th><th>REQ.</th><th>ACT</th><th>FINAL</th>
            <{{-- td rowspan="4" class="tc-center">
                @if($metallographicProperties->isNotEmpty())
                    @foreach($metallographicProperties as $property)
                        <div>{{ $property['name'] }}: {{ ($property['final'] ?? null) !== null && ($property['final'] ?? '') !== '' ? $property['final'] : '-' }}</div>
                    @endforeach
                @else
                    {{ $staticCertificateValues['microstructure'] }}
                @endif
            </td> --}}
            <td rowspan="4" class="tc-center">{{ filled($staticCertificateValues['hardness']) ? $staticCertificateValues['hardness'] : '-' }}</td>
        </tr>
        @foreach(['H2' => 'hydrogen', 'O2' => 'oxygen', 'N2' => 'nitrogen'] as $gas => $needle)
            @php
                $gasProperty = $gasProperties->first(fn ($property) => str_contains(strtolower($property['name']), $needle) || str_contains(strtolower($property['name']), strtolower($gas)));
            @endphp
            <tr>
                <td>{{ $gas }}</td>
                <td>{{ ($gasProperty['minimum'] ?? null) !== null && ($gasProperty['minimum'] ?? '') !== '' ? $gasProperty['minimum'] : '-' }}</td>
                <td>{{ ($gasProperty['actual'] ?? null) !== null && ($gasProperty['actual'] ?? '') !== '' ? $gasProperty['actual'] : '-' }}</td>
                <td>{{ ($gasProperty['final'] ?? null) !== null && ($gasProperty['final'] ?? '') !== '' ? $gasProperty['final'] : '-' }}</td>
            </tr>
        @endforeach
    </table>

    <table class="tc-signatures">
        <tr>
            <td>Prepared By:<br>{{ $staticCertificateValues['prepared_by'] }}</td>
            <td>Checked By:<br>{{ $staticCertificateValues['checked_by'] }}</td>
            <td>Certificate Approved By:<br>{{ $staticCertificateValues['approved_by'] }}</td>
        </tr>
    </table>

    <table class="tc-footer">
        @if($branch?->certificate_desc)
            <tr><td>{{ $branch->certificate_desc }}</td></tr>
        @endif
        <tr><td>{{ $branch?->address ?? '' }}</td></tr>
        <tr>
            <td>
                {{ $branch?->phone ?? '' }}
                @if($branch?->email) &nbsp; | &nbsp; {{ $branch->email }} @endif
                @if($branch?->website) &nbsp; | &nbsp; {{ $branch->website }} @endif
            </td>
        </tr>
    </table>
</div>
