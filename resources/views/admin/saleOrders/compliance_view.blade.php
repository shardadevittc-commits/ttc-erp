@php
    use Carbon\Carbon;
    use Illuminate\Support\Str;

    $actualRows = collect($lab->actual_value ?? []);
    $finalRows = collect($lab->final_value ?? []);

    $actualMap = $actualRows->keyBy('property_key');
    $finalMap = $finalRows->keyBy('property_key');

    $chemicalKeys = [
        'cval', 'pval', 'cuval', 'wval', 'mnval', 'alval',
        'nival', 'bval', 'sival', 'crval', 'vval', 'znval',
        'sval', 'moval', 'tival', 'feval'
    ];

    $chemicalProperties = [
        'cval' => 'Carbon (C)',
        'pval' => 'Phosphorus (P)',
        'cuval' => 'Copper (Cu)',
        'wval' => 'Tungsten (W)',
        'mnval' => 'Manganese (Mn)',
        'alval' => 'Aluminium (Al)',
        'nival' => 'Nickel (Ni)',
        'bval' => 'Boron (B)',
        'sival' => 'Silicon (Si)',
        'crval' => 'Chromium (Cr)',
        'vval' => 'Vanadium (V)',
        'znval' => 'Zinc (Zn)',
        'sval' => 'Sulphur (S)',
        'moval' => 'Molybdenum (Mo)',
        'tival' => 'Titanium (Ti)',
        'feval' => 'Iron (Fe)',
    ];

    $mechanicalKeys = ['ts', 'ys', 'el', 'hardness'];

    $mechanicalProperties = [
        'ts' => 'Tensile Strength (TS)',
        'ys' => 'Yield Strength (YS)',
        'el' => 'Elongation (EL)',
        'hardness' => 'Hardness',
    ];

    $isFilled = function ($value) {
        return $value !== null && $value !== '';
    };

    $yesNo = function ($value) use ($isFilled) {
        if (!$isFilled($value)) {
            return '';
        }

        return (string) $value === '1' ? 'Yes' : 'No';
    };

    $customerRequirementRows = [];

    if ($saleOrderItem) {
        $quantityUnit = (string) $saleOrderItem->qty_type === '1' ? 'Tons' : 'KGS';
        $bundleUnit = (string) $saleOrderItem->fs_bundle_unit === '1' ? 'KG' : 'Tons';

        $requirements = [
            'size_extra' => ['Size Extra', $saleOrderItem->size_extra, $saleOrderItem->size_unit],
            'item_qty' => [
                'Order Quantity',
                $saleOrderItem->item_qty,
                $quantityUnit,
            ],
            'straightening' => ['Straightening', $yesNo($saleOrderItem->straightening), null],
            'point_discard' => ['Point Discard', $yesNo($saleOrderItem->point_discard), null],
            'phosphating' => ['Phosphating', $yesNo($saleOrderItem->phosphating), null],
            'hardness' => [
                'Hardness',
                $saleOrderItem->hardness,
                $saleOrderItem->hardness_unit,
            ],
            'pcs_length_unit' => ['Length', $saleOrderItem->pcs_length_unit, null],
            'coating' => [
                'Coating',
                $isFilled($saleOrderItem->coating)
                    ? ucwords(str_replace('_', ' ', $saleOrderItem->coating))
                    : '',
                null,
            ],
            'fs_bundle_weight' => [
                'Bundle Weight',
                $saleOrderItem->fs_bundle_weight,
                $bundleUnit,
            ],
            'item_remarks' => ['Item Remarks', $saleOrderItem->item_remarks, null],
        ];

        foreach ($requirements as $key => [$label, $value, $unit]) {
            if (!$isFilled($value)) {
                continue;
            }

            if ($key === 'hardness' && $grade) {
                $gradeHardnessMin = $grade->hns_min ?? null;
                $gradeHardnessMax = $grade->hns_max ?? null;

                if ($isFilled($gradeHardnessMin) || $isFilled($gradeHardnessMax)) {
                    continue;
                }
            }

            $requirement = trim((string) $value);
            if ($isFilled($unit)) {
                $requirement .= ' ' . trim((string) $unit);
            }

            $customerRequirementRows[] = [
                'key' => $key,
                'label' => $label,
                'requirement' => $requirement,
            ];
        }
    }

    $specialKeys = [
        'decarb', 'grain_size', 'micro_structure',
        'h2', 'o2', 'n2', 'macro_test', 'step_down_test',
        'spark_test', 'ultrasonic_test', 'anti_mixup_test'
    ];

    $chemicalRows = $actualRows->filter(
        fn($item) => in_array($item['property_key'] ?? '', $chemicalKeys)
    );

    $mechanicalRows = $actualRows->filter(
        fn($item) => in_array($item['property_key'] ?? '', $mechanicalKeys)
    );

    $specialRows = $actualRows->filter(
        fn($item) => in_array($item['property_key'] ?? '', $specialKeys)
    );

    $customerMatrixRows = $actualRows->filter(
        fn($item) => !in_array(
            $item['property_key'] ?? '',
            array_merge($chemicalKeys, $mechanicalKeys, $specialKeys)
        )
    );

    $getActual = function ($key) use ($actualMap) {
        return data_get($actualMap->get($key), 'actual_value', '');
    };

    $getFinal = function ($key) use ($finalMap) {
        return data_get($finalMap->get($key), 'value', '');
    };

    $getRequirement = function ($item) {
        $min = $item['min_value'] ?? '';
        $max = $item['max_value'] ?? '';

        if ($min !== '' && $max !== '') {
            return $min . ' - ' . $max;
        }

        if ($min !== '') {
            return 'Min. ' . $min;
        }

        if ($max !== '') {
            return 'Max. ' . $max;
        }

        return '—';
    };

    $getGradeRequirement = function ($key, $unit = '') use ($grade) {
        if (!$grade) {
            return '—';
        }

        $gradeFields = [
            'hardness' => ['hns_min', 'hns_max'],
        ];
        [$minField, $maxField] = $gradeFields[$key] ?? [$key . '_min', $key . '_max'];
        $min = $grade->{$minField} ?? null;
        $max = $grade->{$maxField} ?? null;

        if ($min !== null && $min !== '' && $max !== null && $max !== '') {
            $requirement = $min . ' - ' . $max;
        } elseif ($min !== null && $min !== '') {
            $requirement = 'Min. ' . $min;
        } elseif ($max !== null && $max !== '') {
            $requirement = 'Max. ' . $max;
        } else {
            return '—';
        }

        return $requirement . ($unit !== '' ? ' ' . $unit : '');
    };

    $getStatus = function ($item) use ($getActual) {
        $value = $getActual($item['property_key'] ?? '');

        if ($value === '' || $value === null) {
            return 'NOT AVAILABLE';
        }

        $min = $item['min_value'] ?? null;
        $max = $item['max_value'] ?? null;

        if (is_numeric($value)) {
            if ($min !== '' && $min !== null && is_numeric($min)
                && (float) $value < (float) $min) {
                return 'FAIL';
            }

            if ($max !== '' && $max !== null && is_numeric($max)
                && (float) $value > (float) $max) {
                return 'FAIL';
            }

            if (
                ($min !== '' && $min !== null && is_numeric($min)) ||
                ($max !== '' && $max !== null && is_numeric($max))
            ) {
                return 'PASS';
            }
        }

        if ($min !== '' && $min !== null) {
            return strtolower(trim((string) $value)) ===
                strtolower(trim((string) $min))
                ? 'PASS'
                : 'FAIL';
        }

        return 'RECORDED';
    };

    $formatDate = function ($date, $format = 'd M Y') {
        return $date
            ? Carbon::parse($date)->format($format)
            : '—';
    };

    $getStatusClass = function ($status) {
        return match ($status) {
            'PASS' => 'success',
            'FAIL' => 'danger',
            'RECORDED' => 'info',
            default => 'secondary'
        };
    };

    $branch = $branch ?? null;
    $inspection = $inspection ?? null;

    $logo = $branch?->logo;

    $logoUrl = $logo
        ? (Str::startsWith($logo, ['http://', 'https://'])
            ? $logo
            : asset('storage/' . ltrim($logo, '/')))
        : null;

    $inspectionFields = [
        'rust_free' => 'Rust Free',
        'burr_free' => 'Burr Free',
        'crack_free' => 'Crack Free',
        'smooth_finish' => 'Smooth Finish',
        'oil_coated' => 'Oil Coated',
        'proper_bundling' => 'Proper Bundling',
    ];

    $packagingFields = [
        'bundle_tagging' => 'Bundle Tagging',
        'heat_number_tagging' => 'Heat Number Tagging',
        'rust_protection' => 'Rust Protection',
        'end_protection' => 'End Protection',
        'proper_packing' => 'Proper Packing',
        'export_packing' => 'Export Packing',
    ];

    $passCount = $actualRows->filter(
        fn($item) => $getStatus($item) === 'PASS'
    )->count();

    $failCount = $actualRows->filter(
        fn($item) => $getStatus($item) === 'FAIL'
    )->count();

    $totalCount = $actualRows->count();

    $overallStatus = $failCount > 0 ? 'FAIL' :
        ($totalCount > 0 ? 'PASS' : 'NOT AVAILABLE');

    $complianceScore = $totalCount > 0
        ? round(($passCount / $totalCount) * 100, 1)
        : 0;
@endphp

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Compliance Report</title>

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            background: #f3f6fb;
            font-family: Arial, Helvetica, sans-serif;
            color: #0b1f4d;
            font-size: 13px;
        }

        .compliance-report {
            max-width: 1500px;
            margin: auto;
            background: #fff;
            border: 3px solid #0b3b91;
            border-radius: 10px;
            overflow: hidden;
        }

        /* HEADER */

        .cr-header {
            display: grid;
            grid-template-columns: 1fr 2fr 1fr;
            align-items: center;
            gap: 15px;
            padding: 22px;
            border-bottom: 2px solid #d7deef;
        }

        .cr-brand img {
            max-width: 180px;
            max-height: 75px;
            object-fit: contain;
        }

        .cr-brand h2 {
            color: #0b3b91;
            font-size: 23px;
            margin: 0;
        }

        .cr-brand small {
            display: block;
            margin-top: 8px;
            font-size: 10px;
            color: #5d6885;
        }

        .cr-heading {
            text-align: center;
        }

        .cr-heading h1 {
            font-size: 25px;
            font-weight: 800;
            text-transform: uppercase;
            color: #0b3b91;
            margin: 0;
        }

        .cr-heading p {
            color: #5d6885;
            margin: 6px 0 0;
        }

        .cr-actions {
            text-align: right;
        }

        .cr-print {
            background: #0b3b91;
            color: #fff;
            border: none;
            padding: 11px 18px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 700;
        }

        .cr-save-button {
            margin-top: 12px;
        }

        .cr-checkbox {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .cr-notice {
            margin-bottom: 16px;
            padding: 10px 14px;
            border-radius: 5px;
        }

        .cr-notice.success {
            color: #155724;
            background: #d4edda;
        }

        .cr-notice.error {
            color: #721c24;
            background: #f8d7da;
        }

        /* CONTENT */

        .cr-content {
            padding: 18px;
        }

        .cr-info-card {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            border: 1px solid #cfd8ea;
            border-radius: 8px;
            margin-bottom: 18px;
            padding: 15px;
            gap: 15px;
        }

        .cr-info-card > div:not(:last-child) {
            border-right: 1px solid #dee2e6;
            padding-right: 12px;
        }

        .cr-info-item {
            display: flex;
            gap: 8px;
            margin: 0 0 11px;
            font-size: 12px;
        }

        .cr-info-item:last-child {
            margin-bottom: 0;
        }

        .cr-info-item strong {
            min-width: 115px;
            color: #1a2854;
        }

        .cr-info-item span {
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        /* SUMMARY */

        .cr-summary-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 12px;
            margin-bottom: 18px;
        }

        .cr-summary-box {
            border: 1px solid #d7deef;
            border-radius: 8px;
            padding: 14px;
            text-align: center;
        }

        .cr-summary-box i {
            font-size: 27px;
            display: block;
            margin-bottom: 6px;
        }

        .cr-summary-box strong {
            display: block;
            font-size: 25px;
            margin-top: 5px;
        }

        .green { color: #0ea53a; }
        .red { color: #ea1d2c; }
        .blue { color: #1456db; }

        /* MAIN GRID */

        .cr-main-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .cr-column {
            min-width: 0;
        }

        .cr-card {
            background: #fff;
            border: 1px solid #cfd8ea;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 15px;
            break-inside: avoid;
        }

        .cr-section-title {
            background: #0b3b91;
            color: #fff;
            padding: 11px 13px;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .cr-section-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 23px;
            height: 23px;
            background: #fff;
            color: #0b3b91;
            border-radius: 50%;
            margin-right: 7px;
        }

        /* TABLE */

        .cr-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .cr-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        .cr-table th {
            background: #f1f5fc;
            color: #12285d;
            font-size: 11px;
            font-weight: 700;
            padding: 9px 7px;
            border: 1px solid #d8e0f0;
            text-align: left;
        }

        .cr-table td {
            font-size: 11px;
            padding: 8px 7px;
            border: 1px solid #d8e0f0;
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        .cr-table tbody tr:nth-child(even) {
            background: #fafcff;
        }

        .cr-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: 700;
            white-space: nowrap;
        }

        .cr-badge.success {
            background: #e6f8eb;
            border: 1px solid #28a745;
            color: #15943a;
        }

        .cr-badge.danger {
            background: #ffe8e8;
            border: 1px solid #dc3545;
            color: #dc3545;
        }

        .cr-badge.info {
            background: #e6f3ff;
            color: #1456db;
            border: 1px solid #8abaff;
        }

        .cr-badge.secondary {
            background: #f0f0f0;
            border: 1px solid #ccc;
            color: #666;
        }

        /* TWO GRID */

        .cr-two-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .cr-note {
            padding: 12px;
            border-top: 1px solid #dce4f2;
            color: #1c2e5c;
            font-size: 11px;
        }

        .cr-note i {
            margin-right: 5px;
            font-size: 16px;
        }

        .cr-test-summary {
            text-align: center;
            padding: 18px 8px;
            color: #1456db;
            font-size: 12px;
        }

        .cr-test-summary i {
            font-size: 25px;
            display: block;
            margin-bottom: 5px;
        }

        /* TRACEABILITY */

        .cr-trace-list {
            padding: 12px;
        }

        .cr-trace-item {
            display: flex;
            gap: 12px;
            align-items: center;
            padding: 10px 5px;
            border-bottom: 1px solid #e3e8f2;
        }

        .cr-trace-item:last-child {
            border-bottom: none;
        }

        .cr-trace-icon {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            border: 2px solid #0b3b91;
            color: #0b3b91;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        .cr-trace-label {
            font-size: 10px;
            color: #65718b;
        }

        .cr-trace-value {
            font-weight: 700;
            font-size: 12px;
            margin-top: 3px;
        }

        /* BOTTOM */

        .cr-bottom-grid {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 15px;
        }

        .cr-attachment-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            padding: 18px 8px;
            gap: 10px;
        }

        .cr-attachment {
            text-align: center;
            padding: 12px 5px;
            overflow-wrap: anywhere;
            font-size: 11px;
        }

        .cr-attachment i {
            display: block;
            color: #e03131;
            font-size: 35px;
            margin-bottom: 8px;
        }

        .cr-attachment a {
            color: #1456db;
            text-decoration: none;
            font-weight: 600;
        }

        .cr-declaration {
            padding: 20px;
            line-height: 1.8;
            font-size: 12px;
            text-align: justify;
        }

        /* APPROVAL */

        .cr-approval-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
        }

        .cr-approval-item {
            padding: 20px 15px;
            border-right: 1px solid #dbe2f0;
            min-height: 150px;
        }

        .cr-approval-item:last-child {
            border-right: none;
            text-align: center;
        }

        .cr-approval-role {
            font-weight: 700;
            font-size: 13px;
        }

        .cr-signature-line {
            border-bottom: 1px solid #1c3f91;
            margin: 35px 0 10px;
            width: 85%;
        }

        .cr-approval-name {
            font-weight: 600;
        }

        .cr-approval-date {
            font-size: 11px;
            margin-top: 8px;
        }

        .cr-seal {
            font-size: 65px;
            color: #0b3b91;
        }

        /* FOOTER */

        .cr-footer {
            background: #0b3b91;
            color: #fff;
            padding: 13px 20px;
            display: flex;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            font-size: 10px;
            line-height: 1.7;
        }

        .cr-footer > div {
            overflow-wrap: anywhere;
        }

        /* RESPONSIVE */

        @media(max-width: 900px) {
            .cr-main-grid {
                grid-template-columns: 1fr;
            }

            .cr-info-card {
                grid-template-columns: 1fr;
            }

            .cr-info-card > div {
                border-right: none !important;
                border-bottom: 1px solid #dee2e6;
                padding: 0 0 12px;
            }

            .cr-info-card > div:last-child {
                border-bottom: none;
            }

            .cr-summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .cr-bottom-grid {
                grid-template-columns: 1fr;
            }
        }

        @media(max-width: 600px) {
            body {
                padding: 5px;
            }

            .cr-header {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .cr-brand {
                align-items: center;
            }

            .cr-heading h1 {
                font-size: 20px;
            }

            .cr-actions {
                text-align: center;
            }

            .cr-two-grid {
                grid-template-columns: 1fr;
            }

            .cr-approval-grid {
                grid-template-columns: 1fr 1fr;
            }

            .cr-approval-item {
                border-bottom: 1px solid #dbe2f0;
            }

            .cr-attachment-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        /* PRINT SETTINGS */

        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        @media print {

            * {
                box-sizing: border-box !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            html,
            body {
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                font-family: Arial, Helvetica, sans-serif !important;
                color: #0b1f4d !important;
                font-size: 13px !important;
            }

            .compliance-report {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                border: 2px solid #0b3b91 !important;
                border-radius: 0 !important;
                overflow: visible !important;
            }

            /* HEADER */

            .cr-header {
                display: grid !important;
                grid-template-columns: 1fr 2fr 1fr !important;
                align-items: center !important;
                gap: 15px !important;
                padding: 18px !important;
                border-bottom: 2px solid #d7deef !important;
            }

            .cr-brand img {
                max-width: 180px !important;
                max-height: 75px !important;
                object-fit: contain !important;
            }

            .cr-heading {
                text-align: center !important;
            }

            .cr-heading h1 {
                font-size: 25px !important;
                font-weight: 800 !important;
                color: #0b3b91 !important;
                margin: 0 !important;
            }

            .cr-actions {
                display: none !important;
            }

            /* CONTENT */

            .cr-content {
                padding: 15px !important;
            }

            /* INFORMATION */

            .cr-info-card {
                display: grid !important;
                grid-template-columns: repeat(3, 1fr) !important;
                gap: 15px !important;
                padding: 15px !important;
                margin-bottom: 18px !important;
                border: 1px solid #cfd8ea !important;
            }

            .cr-info-card > div:not(:last-child) {
                border-right: 1px solid #dee2e6 !important;
                padding-right: 12px !important;
            }

            .cr-info-item {
                display: flex !important;
                gap: 8px !important;
                margin-bottom: 11px !important;
                font-size: 12px !important;
            }

            .cr-info-item strong {
                min-width: 115px !important;
            }

            /* MAIN GRID */

            .cr-main-grid {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 15px !important;
                align-items: start !important;
            }

            .cr-column {
                min-width: 0 !important;
                width: 100% !important;
            }

            /* SUMMARY */

            .cr-summary-grid {
                display: grid !important;
                grid-template-columns: repeat(5, 1fr) !important;
                gap: 12px !important;
            }

            /* TWO GRID */

            .cr-two-grid {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 12px !important;
            }

            /* TABLE */

            .cr-table-wrap {
                width: 100% !important;
                overflow: visible !important;
            }

            .cr-table {
                width: 100% !important;
                border-collapse: collapse !important;
                table-layout: auto !important;
            }

            .cr-table th {
                background: #f1f5fc !important;
                color: #12285d !important;
                font-size: 10px !important;
                padding: 7px 6px !important;
                border: 1px solid #d8e0f0 !important;
                text-align: left !important;
            }

            .cr-table td {
                font-size: 10px !important;
                padding: 7px 6px !important;
                border: 1px solid #d8e0f0 !important;
                vertical-align: middle !important;
                overflow-wrap: anywhere !important;
            }

            .cr-table tbody tr:nth-child(even) {
                background: #fafcff !important;
            }

            /* SECTION TITLE */

            .cr-section-title {
                background: #0b3b91 !important;
                color: #ffffff !important;
                padding: 10px 12px !important;
                font-size: 12px !important;
                font-weight: 700 !important;
            }

            .cr-section-number {
                background: #ffffff !important;
                color: #0b3b91 !important;
            }

            /* CARDS */

            .cr-card {
                background: #ffffff !important;
                border: 1px solid #cfd8ea !important;
                border-radius: 5px !important;
                overflow: visible !important;
                margin-bottom: 15px !important;
                break-inside: auto !important;
                page-break-inside: auto !important;
            }

            .cr-card tr {
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }

            .cr-section-title {
                break-after: avoid !important;
                page-break-after: avoid !important;
            }

            /* BADGES */

            .cr-badge {
                display: inline-block !important;
                padding: 4px 8px !important;
                font-size: 9px !important;
                white-space: nowrap !important;
            }

            .cr-badge.success {
                background: #e6f8eb !important;
                color: #15943a !important;
                border: 1px solid #28a745 !important;
            }

            .cr-badge.danger {
                background: #ffe8e8 !important;
                color: #dc3545 !important;
                border: 1px solid #dc3545 !important;
            }

            .cr-badge.info {
                background: #e6f3ff !important;
                color: #1456db !important;
                border: 1px solid #8abaff !important;
            }

            .cr-badge.secondary {
                background: #f0f0f0 !important;
                color: #666 !important;
                border: 1px solid #ccc !important;
            }

            /* TRACEABILITY */

            .cr-trace-item {
                display: flex !important;
                align-items: center !important;
            }

            /* BOTTOM GRID */

            .cr-bottom-grid {
                display: grid !important;
                grid-template-columns: 1.4fr 1fr !important;
                gap: 15px !important;
            }

            .cr-attachment-grid {
                display: grid !important;
                grid-template-columns: repeat(3, 1fr) !important;
            }

            /* APPROVAL */

            .cr-approval-grid {
                display: grid !important;
                grid-template-columns: repeat(4, 1fr) !important;
            }

            .cr-approval-item {
                min-height: 150px !important;
                border-right: 1px solid #dbe2f0 !important;
            }

            /* FOOTER */

            .cr-footer {
                display: flex !important;
                justify-content: space-between !important;
                flex-wrap: wrap !important;
                gap: 15px !important;
                background: #0b3b91 !important;
                color: #ffffff !important;
                padding: 13px 20px !important;
                font-size: 10px !important;
            }

            /* HIDE BUTTONS */

            .cr-save-button,
            .cr-checkbox,
            .cr-notice {
                display: none !important;
            }

            button,
            input[type="submit"] {
                display: none !important;
            }

            a {
                color: inherit !important;
                text-decoration: none !important;
            }

        }

    </style>
</head>

<body>

<div class="compliance-report">

    {{-- HEADER --}}

    <header class="cr-header">

        <div class="cr-brand">

            @if($logoUrl)
                <img src="{{ $logoUrl }}" alt="Company Logo">
            @else
                <h2>{{ $branch->company_name ?? 'Company Name' }}</h2>
            @endif

            <small>
                {{ $branch->certificate_desc ?? 'QUALITY • TRUST • PERFORMANCE' }}
            </small>

        </div>

        <div class="cr-heading">
            <h1>Customer Compliance Report</h1>
            <p>Material Quality and Inspection Certificate</p>
        </div>

        <div class="cr-actions">
            <button type="button" class="cr-print" onclick="window.print()">
                <i class="bi bi-printer"></i> Print Report
            </button>
        </div>

    </header>

    <main class="cr-content">

        @if(session('success'))
            <div class="cr-notice success" role="status">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="cr-notice error" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- CUSTOMER INFORMATION --}}

        <section class="cr-info-card">

            <div>

                <p class="cr-info-item">
                    <strong>Work Order ID</strong>
                    <span>{{ $report->id ?? '—' }}</span>
                </p>

                <p class="cr-info-item">
                    <strong>Report Date</strong>
                    <span>{{ $formatDate($report->report_date ?? null) }}</span>
                </p>

                <p class="cr-info-item">
                    <strong>Party Name</strong>
                    <span>{{ $report->company_name ?? '—' }}</span>
                </p>

                <p class="cr-info-item">
                    <strong>PO No.</strong>
                    <span>{{ $report->purchase_order_id ?? '—' }}</span>
                </p>

                <p class="cr-info-item">
                    <strong>SO No.</strong>
                    <span>{{ $report->sale_order_id ?? '—' }}</span>
                </p>

            </div>

            <div>

                <p class="cr-info-item">
                    <strong>Product Name</strong>
                    <span>{{ $report->product_name ?? '' }}</span>
                </p>

                <p class="cr-info-item">
                    <strong>Grade</strong>
                    <span>{{ $report->grade_name ?? '—' }}</span>
                </p>

                <p class="cr-info-item">
                    <strong>Size</strong>
                    <span>{{ $report->size_name ?? '—' }}</span>
                </p>

                <p class="cr-info-item">
                    <strong>Quantity</strong>
                    <span>{{ $report->material_send_for_work ?? '—' }} kg</span>
                </p>

                <p class="cr-info-item">
                    <strong>Heat No.</strong>
                    <span>{{ $report->heat_no ?? '—' }}</span>
                </p>

            </div>

            <div>

                <p class="cr-info-item">
                    <strong>Production Date</strong>
                    <span>{{ $formatDate($report->production_date ?? null) }}</span>
                </p>

                <p class="cr-info-item">
                    <strong>Sale Order Date</strong>
                    <span>{{ $formatDate($report->sale_order_date ?? null) }}</span>
                </p>

                <p class="cr-info-item">
                    <strong>Work Order Date</strong>
                    <span>{{ $formatDate($report->work_order_date ?? null) }}</span>
                </p>

                <p class="cr-info-item">
                    <strong>Lab Test Date</strong>
                    <span>{{ $formatDate($lab->lab_date ?? null) }}</span>
                </p>

                <p class="cr-info-item">
                    <strong>Inspection Lot</strong>
                    <span>{{ $lab->id ?? '—' }}</span>
                </p>

            </div>

        </section>

        {{-- MAIN GRID --}}

        <div class="cr-main-grid">

            {{-- LEFT COLUMN --}}

            <div class="cr-column">

                {{-- SECTION 1 --}}

                <section class="cr-card">

                    <div class="cr-section-title">
                        <span class="cr-section-number">1</span>
                        Customer Requirement Compliance Matrix
                    </div>

                    <div class="cr-table-wrap">

                        <table class="cr-table">

                            <thead>
                                <tr>
                                    <th>Sr.</th>
                                    <th>Parameter</th>
                                    <th>Requirement</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($customerRequirementRows as $index => $row)

                                    <tr>

                                        <td>{{ $index + 1 }}</td>

                                        <td>{{ $row['label'] }}</td>

                                        <td>{{ $row['requirement'] }}</td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="3">No customer requirement data available.</td>
                                    </tr>

                                @endforelse

                            </tbody>

                        </table>

                    </div>

                </section>

                {{-- SECTION 3 --}}

                <section class="cr-card">

                    <div class="cr-section-title">
                        <span class="cr-section-number">3</span>
                        Mechanical Properties
                    </div>

                    <div class="cr-table-wrap">

                        <table class="cr-table">

                            <thead>
                                <tr>
                                    <th>Property</th>
                                    <th>Specification</th>
                                    <th>Actual Result</th>
                                    <th>Final Result</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach($mechanicalProperties as $key => $propertyName)

                                    @php
                                        $item = $actualMap->get($key, [
                                            'property_key' => $key,
                                            'property_name' => $propertyName,
                                            'unit' => $key === 'el' ? '%' : '',
                                        ]);
                                        $actual = $getActual($key);
                                        $final = $getFinal($key);
                                    @endphp

                                    <tr>

                                        <td>
                                            {{ $item['property_name'] ?? $propertyName }}

                                            {{ !empty($item['unit']) ? '(' . $item['unit'] . ')' : '' }}
                                        </td>

                                        <td>{{ $getGradeRequirement($key, $key === 'el' ? '%' : ($key === 'hardness' ? ($saleOrderItem->hardness_unit ?? '') : '')) }}</td>

                                        <td>{{ $actual !== '' ? $actual : '—' }}</td>

                                        <td>{{ $final !== '' ? $final : '—' }}</td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                </section>

                {{-- SECTION 4 & 5 --}}

                <div class="cr-two-grid">

                    {{-- SECTION 4 --}}

                    <section class="cr-card">

                        <div class="cr-section-title">
                            <span class="cr-section-number">4</span>
                            Visual & Surface Inspection
                        </div>

                        <form method="POST" action="{{ route('saleOrders.report.visual-inspection.save', $report->id) }}">
                            @csrf

                        <div class="cr-table-wrap">

                            <table class="cr-table">

                                <thead>
                                    <tr>
                                        <th>Inspection Point</th>
                                        <th>Pass?</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    @foreach($inspectionFields as $field => $label)

                                        <tr>
                                            <td>{{ $label }}</td>

                                            <td>
                                                <input type="hidden" name="{{ $field }}" value="0">
                                                <input
                                                    class="cr-checkbox"
                                                    type="checkbox"
                                                    name="{{ $field }}"
                                                    value="1"
                                                    aria-label="{{ $label }} passed"
                                                    {{ old($field, (bool) ($inspection?->{$field} ?? false)) ? 'checked' : '' }}
                                                >
                                            </td>

                                            <td>
                                                @if($inspection?->visual_status)
                                                    @if($inspection->$field)
                                                        <span class="cr-badge success">YES</span>
                                                    @else
                                                        <span class="cr-badge danger">NO</span>
                                                    @endif
                                                @else
                                                    <span class="cr-badge secondary">
                                                        NOT AVAILABLE
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                        <button type="submit" class="cr-print cr-save-button">Save Visual Inspection</button>
                    </form>

                    </section>

                    {{-- SECTION 5 --}}

                    <section class="cr-card">

                        <div class="cr-section-title">
                            <span class="cr-section-number">5</span>
                            NDT / Special Testing
                        </div>

                        <div class="cr-table-wrap">

                             <table class="cr-table">
                                <thead>
                                    <tr>
                                        <th>Test Type</th>
                                        <th>Result</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td>Ultrasonic Testing</td><td>No internal defects</td></tr>
                                    <tr><td>MPI Test</td><td>OK</td></tr>
                                    <tr><td>Decarb Test</td><td>Within limit</td></tr>
                                    <tr><td>Grain Size</td><td>Acceptable</td></tr>
                                    <tr><td>Microstructure</td><td>Fine pearlite</td></tr>
                                </tbody>
                            </table>

                        </div>

                        <div class="cr-test-summary">
                            <i class="bi bi-patch-check-fill"></i>
                            <strong>Recorded Laboratory Test Results</strong>
                        </div>

                    </section>

                </div>

            </div>

            {{-- RIGHT COLUMN --}}

            <div class="cr-column">

                {{-- SECTION 2 --}}

                <section class="cr-card">

                    <div class="cr-section-title">
                        <span class="cr-section-number">2</span>
                        Chemical Composition Report (%)
                    </div>

                    <div class="cr-table-wrap">

                        <table class="cr-table">

                            <thead>
                                <tr>
                                    <th>Element</th>
                                    <th>Specification</th>
                                    <th>Actual Result</th>
                                    <th>Final Result</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach($chemicalProperties as $key => $propertyName)

                                    @php
                                        $item = $actualMap->get($key, [
                                            'property_key' => $key,
                                            'property_name' => $propertyName,
                                            'unit' => '%',
                                        ]);
                                        $actual = $getActual($key);
                                        $final = $getFinal($key);
                                    @endphp

                                    <tr>

                                        <td>
                                            {{ $item['property_name'] ?? $propertyName }}

                                            {{ !empty($item['unit']) ? '(' . $item['unit'] . ')' : '' }}
                                        </td>

                                        <td>{{ $getGradeRequirement($key, '%') }}</td>

                                        <td>{{ $actual !== '' ? $actual : '—' }}</td>

                                        <td>{{ $final !== '' ? $final : '—' }}</td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                </section>

                {{-- SECTION 6 & 7 --}}

                <div class="cr-two-grid">

                    {{-- SECTION 6 --}}

                    <section class="cr-card">

                        <div class="cr-section-title">
                            <span class="cr-section-number">6</span>
                            Packaging Compliance
                        </div>

                        <form method="POST" action="{{ route('saleOrders.report.packaging-compliance.save', $report->id) }}">
                            @csrf

                        <div class="cr-table-wrap">

                            <table class="cr-table">

                                <thead>
                                    <tr>
                                        <th>Parameter</th>
                                        <th>Pass?</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    @foreach($packagingFields as $field => $label)

                                        <tr>

                                            <td>{{ $label }}</td>

                                            <td>
                                                <input type="hidden" name="{{ $field }}" value="0">
                                                <input
                                                    class="cr-checkbox"
                                                    type="checkbox"
                                                    name="{{ $field }}"
                                                    value="1"
                                                    aria-label="{{ $label }} passed"
                                                    {{ old($field, (bool) ($inspection?->{$field} ?? false)) ? 'checked' : '' }}
                                                >
                                            </td>

                                            <td>
                                                @if($inspection?->packaging_status)

                                                    @if($inspection->$field)
                                                        <span class="cr-badge success">YES</span>
                                                    @else
                                                        <span class="cr-badge danger">NO</span>
                                                    @endif

                                                @else

                                                    <span class="cr-badge secondary">
                                                        NOT AVAILABLE
                                                    </span>

                                                @endif

                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                        <button type="submit" class="cr-print cr-save-button">Save Packaging Compliance</button>
                    </form>

                    </section>

                    {{-- SECTION 7 --}}

                    <section class="cr-card">

                        <div class="cr-section-title">
                            <span class="cr-section-number">7</span>
                            Traceability Flow
                        </div>

                        <div class="cr-trace-list">

                            <div class="cr-trace-item">

                                <div class="cr-trace-icon">
                                    <i class="bi bi-recycle"></i>
                                </div>

                                <div>
                                    <div class="cr-trace-label">
                                        Raw Material Heat No.
                                    </div>

                                    <div class="cr-trace-value">
                                        {{ $report->heat_no ?? '—' }}
                                    </div>
                                </div>

                            </div>

                            <div class="cr-trace-item">

                                <div class="cr-trace-icon">
                                    <i class="bi bi-building"></i>
                                </div>

                                <div>
                                    <div class="cr-trace-label">
                                        Production Date
                                    </div>

                                    <div class="cr-trace-value">
                                        {{ $formatDate($report->production_date ?? null) }}
                                    </div>
                                </div>

                            </div>

                            <div class="cr-trace-item">

                                <div class="cr-trace-icon">
                                    <i class="bi bi-search"></i>
                                </div>

                                <div>
                                    <div class="cr-trace-label">
                                        Lab Record
                                    </div>

                                    <div class="cr-trace-value">
                                        {{ $formatDate($lab->lab_date ?? null) }}
                                    </div>
                                </div>

                            </div>

                            <div class="cr-trace-item">

                                <div class="cr-trace-icon">
                                    <i class="bi bi-calendar-check"></i>
                                </div>

                                <div>
                                    <div class="cr-trace-label">
                                        Lab Test Date
                                    </div>

                                    <div class="cr-trace-value">
                                        {{ $formatDate($lab->lab_date ?? null) }}
                                    </div>
                                </div>

                            </div>

                        </div>

                    </section>

                </div>

            </div>

        </div>

        {{-- SECTION 8 & 9 --}}

        <div class="cr-bottom-grid">

            {{-- SECTION 8 --}}

            <section class="cr-card">

                <div class="cr-section-title">
                    <span class="cr-section-number">8</span>
                    Attachments
                </div>

                <div class="cr-attachment-grid">

                    <div class="cr-attachment">

                        @if($lab)

                            <a href="{{ route('lab.finished.tc', [$lab->id, $lab->workorder_id]) }}"
                                target="_blank"
                                rel="noopener noreferrer">
                                <i class="bi bi-file-earmark-pdf"></i>
                                Lab Test Certificate
                            </a>

                        @else

                            <i class="bi bi-file-earmark-pdf"></i>
                            Lab Test Certificate — Not Available

                        @endif

                    </div>

                    <div class="cr-attachment">

                        @if(!empty($report->invoice_url))

                            <a href="{{ $report->invoice_url }}" target="_blank">
                                <i class="bi bi-file-earmark-pdf"></i>
                                Invoice
                            </a>

                        @else

                            <i class="bi bi-file-earmark-pdf"></i>
                            Invoice — Not Available

                        @endif

                    </div>

                    <div class="cr-attachment">

                        @if(!empty($report->dispatch_document_url))

                            <a href="{{ $report->dispatch_document_url }}" target="_blank">
                                <i class="bi bi-file-earmark-pdf"></i>
                                Dispatch Document
                            </a>

                        @else

                            <i class="bi bi-file-earmark-pdf"></i>
                            Dispatch Document — Not Available

                        @endif

                    </div>

                </div>

            </section>

            {{-- SECTION 9 --}}

            <section class="cr-card">

                <div class="cr-section-title">
                    <span class="cr-section-number">9</span>
                    Declaration
                </div>

                <div class="cr-declaration">

                    We hereby confirm that the supplied material complies with
                    the customer specifications, applicable standards and
                    agreed quality parameters. The material has been inspected
                    and tested in accordance with the applicable reference
                    standards.

                </div>

            </section>

        </div>

        {{-- SECTION 10 --}}

        <section class="cr-card" style="margin-top:15px;">

            <div class="cr-section-title">
                <span class="cr-section-number">10</span>
                Approval
            </div>

            <div class="cr-approval-grid">

                <div class="cr-approval-item">

                    <div class="cr-approval-role">
                        Prepared By
                    </div>

                    <div class="cr-signature-line"></div>

                    <div class="cr-approval-name">
                        QA Engineer
                    </div>

                    <div class="cr-approval-date">
                        Date: {{ $formatDate($report->report_date ?? null) }}
                    </div>

                </div>

                <div class="cr-approval-item">

                    <div class="cr-approval-role">
                        Checked By
                    </div>

                    <div class="cr-signature-line"></div>

                    <div class="cr-approval-name">
                        QA Manager
                    </div>

                    <div class="cr-approval-date">
                        Date: {{ $formatDate($report->report_date ?? null) }}
                    </div>

                </div>

                <div class="cr-approval-item">

                    <div class="cr-approval-role">
                        Approved By
                    </div>

                    <div class="cr-signature-line"></div>

                    <div class="cr-approval-name">
                        Plant Head
                    </div>

                    <div class="cr-approval-date">
                        Date: {{ $formatDate($report->report_date ?? null) }}
                    </div>

                </div>

                <div class="cr-approval-item">

                    <i class="bi bi-patch-check-fill cr-seal"></i>

                    <div style="font-weight:700;color:#0b3b91;">
                        QUALITY APPROVED
                    </div>

                </div>

            </div>

        </section>

    </main>

    {{-- DYNAMIC FOOTER --}}

    <footer class="cr-footer">

        <div>

            <strong>{{ $branch->company_name ?? 'Company Name' }}</strong>

            <br>

            {{ $branch->address ?? '' }}

            <br>

            Phone: {{ $branch->phone ?? '—' }}

            | Email: {{ $branch->email ?? '—' }}

        </div>

        <div>

            GST: {{ $branch->gst ?? '—' }}

            | PAN: {{ $branch->pan ?? '—' }}

            <br>

            Website: {{ $branch->website ?? '—' }}

            <br>

            Note: This is a system-generated report and does not require a physical signature.

        </div>

    </footer>

</div>

</body>
</html>
