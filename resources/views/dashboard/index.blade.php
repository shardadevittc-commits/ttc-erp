
@extends('layouts.app')

@section('title', ucfirst(auth()->user()->role->short_name ?? 'User') . ' Dashboard | TTC Robotronics - Steel Industry ERP')

@section('content')

@php
    $userName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
    $userInitial = strtoupper(substr($user->first_name ?? 'U', 0, 1));
@endphp

<style>
    .dashboard-hero-card {
        background: linear-gradient(120deg, #172554, #1e40af);
        color: #fff;
        border-radius: 16px;
        padding: 28px;
        position: relative;
        overflow: hidden;
    }

    .dashboard-hero-card::after {
        content: "";
        position: absolute;
        width: 220px;
        height: 220px;
        right: -55px;
        top: -90px;
        border-radius: 50%;
        background: rgba(255,255,255,.08);
    }

    .dashboard-hero-card h3 {
        font-weight: 700;
        margin-bottom: 8px;
    }

    .dashboard-hero-card p {
        color: rgba(255,255,255,.75);
        margin-bottom: 0;
    }

    .dashboard-stat-card {
        border: 1px solid #edf0f5;
        border-radius: 14px;
        background: #fff;
        padding: 20px;
        height: 100%;
        transition: .2s ease;
    }

    .dashboard-order-card {
        display: block;
        color: inherit;
        text-decoration: none;
    }

    .dashboard-order-card:focus-visible {
        outline: 3px solid rgba(229, 45, 63, .35);
        outline-offset: 3px;
    }

    .dashboard-order-card.is-notifying {
        border: 2px solid #e52d3f;
        animation: order-notification-pulse 1.8s ease-in-out infinite;
    }

    .order-notification-badge {
        display: inline-block;
        border-radius: 999px;
        background: #e52d3f;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.4;
        padding: 3px 8px;
        white-space: nowrap;
    }

    @keyframes order-notification-pulse {
        0%, 100% {
            background-color: #fff;
            box-shadow: 0 0 0 0 rgba(229, 45, 63, .12);
        }

        50% {
            background-color: #fff5f5;
            box-shadow: 0 0 0 4px rgba(229, 45, 63, .08);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .dashboard-order-card.is-notifying {
            animation: none;
            background-color: #fff5f5;
        }
    }

    .dashboard-stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 24px rgba(15,23,42,.07);
    }

    .stat-icon {
        width: 46px;
        height: 46px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        font-size: 21px;
    }

    .stat-label {
        color: #64748b;
        font-size: 13px;
        margin-bottom: 8px;
    }

    .stat-value {
        color: #172554;
        font-size: 25px;
        font-weight: 700;
        line-height: 1.3;
    }

    .dashboard-panel {
        background: #fff;
        border: 1px solid #edf0f5;
        border-radius: 14px;
        padding: 22px;
        height: 100%;
    }

    .dashboard-panel-title {
        font-size: 16px;
        font-weight: 700;
        color: #172554;
        margin-bottom: 4px;
    }

    .dashboard-panel-subtitle {
        font-size: 12px;
        color: #94a3b8;
    }

    .dashboard-table th {
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        background: #f8fafc;
        padding: 13px 12px;
    }

    .dashboard-table td {
        color: #334155;
        font-size: 13px;
        vertical-align: middle;
        padding: 13px 12px;
    }

    .dashboard-avatar {
        width: 58px;
        height: 58px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #dbeafe;
        color: #1d4ed8;
        font-size: 22px;
        font-weight: 700;
    }

    .status-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .status-unloaded {
        background: #dcfce7;
        color: #15803d;
    }

    .status-weighed {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .status-in-weighing {
        background: #fef3c7;
        color: #b45309;
    }

    .status-pending {
        background: #fee2e2;
        color: #b91c1c;
    }

    .stat-blue {
        background: #dbeafe;
        color: #2563eb;
    }

    .stat-green {
        background: #dcfce7;
        color: #16a34a;
    }

    .stat-orange {
        background: #ffedd5;
        color: #ea580c;
    }

    .stat-purple {
        background: #ede9fe;
        color: #7c3aed;
    }

    .stat-cyan {
        background: #cffafe;
        color: #0891b2;
    }

    .stat-pink {
        background: #fce7f3;
        color: #db2777;
    }

    .dashboard-date-filter {
        background: #fff;
        border: 1px solid #edf0f5;
        border-radius: 14px;
        padding: 18px 22px;
    }

    @media(max-width: 767px) {
        .dashboard-hero-card {
            padding: 22px;
        }

        .stat-value {
            font-size: 21px;
        }

        .dashboard-panel {
            padding: 16px;
        }
    }
</style>

<div class="container-fluid">

    {{-- ==========================================
        1. HERO SECTION
    =========================================== --}}
    <div class="dashboard-hero-card mb-4">
        <div class="row align-items-center">
            <div class="col-12 col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-light text-primary">
                        <i class="fas fa-industry me-1"></i>
                        TTC Robotronics ERP
                    </span>

                    <span class="badge bg-success">
                        <i class="fas fa-circle me-1" style="font-size:7px;"></i>
                        System Active
                    </span>
                </div>

                <h3>
                    Welcome back, {{ $userName ?: ($user->username ?? 'User') }}!
                </h3>

                <p>
                    Manage your steel industry operations, production,
                    material movement and business activities from one place.
                </p>

                <div class="mt-3">
                    <span class="me-3">
                        <i class="far fa-calendar-alt me-1"></i>
                        {{ now()->format('l, d F Y') }}
                    </span>

                    <span>
                        <i class="far fa-clock me-1"></i>
                        {{ now()->format('h:i A') }}
                    </span>
                </div>
            </div>

            <div class="col-lg-4 d-none d-lg-flex justify-content-end">
                <div class="text-end position-relative" style="z-index:1;">
                    <i class="fas fa-industry"
                       style="font-size:90px;color:rgba(255,255,255,.18);"></i>
                    <div class="mt-2 fw-bold">
                        Steel Industry Management
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="dashboard-date-filter mb-4">
        <form method="GET" action="{{ route('dashboard') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-4 col-lg-3">
                <label for="dashboard-period" class="form-label small mb-1">Dashboard date range</label>
                <select id="dashboard-period" name="period" class="form-select form-select-sm">
                    <option value="today" @selected($period === 'today')>Today</option>
                    <option value="week" @selected($period === 'week')>Current Week</option>
                    <option value="month" @selected($period === 'month')>Current Month</option>
                    <option value="year" @selected($period === 'year')>Current Year</option>
                    <option value="custom" @selected($period === 'custom')>Custom Date Range</option>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2 dashboard-custom-date" data-custom-date>
                <label for="dashboard-from-date" class="form-label small mb-1">From Date</label>
                <input id="dashboard-from-date" type="date" name="from_date" class="form-control form-control-sm"
                    value="{{ $universalFilter['from_date'] }}" @required($period === 'custom')>
            </div>
            <div class="col-6 col-md-3 col-lg-2 dashboard-custom-date" data-custom-date>
                <label for="dashboard-to-date" class="form-label small mb-1">To Date</label>
                <input id="dashboard-to-date" type="date" name="to_date" class="form-control form-control-sm"
                    value="{{ $universalFilter['to_date'] }}" @required($period === 'custom')>
            </div>
            <div class="col-12 col-md-auto">
                <button type="submit" class="btn btn-primary btn-sm">
                    Apply Filter
                    <span class="spinner-border spinner-border-sm ms-1 d-none" role="status" aria-hidden="true"></span>
                </button>
            </div>
            <div class="col-12">
                <small class="text-muted">Applies to dashboard statistics, charts, activity, and reports: {{ $dashboardRangeLabel }}</small>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-4">

        {{-- Purchase Orders --}}
        <div class="col-12 col-sm-6 col-xl-6">
            <a href="{{ route('purchase') }}" class="dashboard-stat-card dashboard-order-card{{ ($orderNotificationCounts['purchase'] ?? 0) > 0 ? ' is-notifying' : '' }}" data-order-card="purchase">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="stat-label mb-0">Purchase Orders</div>
                            <span class="order-notification-badge" data-order-notification="purchase" @if (($orderNotificationCounts['purchase'] ?? 0) < 1) hidden @endif>
                                NEW (<span data-order-notification-count>{{ $orderNotificationCounts['purchase'] ?? 0 }}</span>)
                            </span>
                        </div>
                        <div class="stat-value">
                            {{ _rz($stats['total_material_purchase'] ?? 0) }}
                        </div>
                        <small class="text-muted">KGs</small>
                    </div>

                    <div class="stat-icon stat-orange">
                        <i class="fas fa-truck-loading"></i>
                    </div>
                </div>
            </a>
        </div>
         {{-- Sale Orders --}}
        <div class="col-12 col-sm-6 col-xl-6">
            <a href="{{ route('saleOrders') }}" class="dashboard-stat-card dashboard-order-card{{ ($orderNotificationCounts['sale'] ?? 0) > 0 ? ' is-notifying' : '' }}" data-order-card="sale">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="stat-label mb-0">Sale Orders</div>
                            <span class="order-notification-badge" data-order-notification="sale" @if (($orderNotificationCounts['sale'] ?? 0) < 1) hidden @endif>
                                NEW (<span data-order-notification-count>{{ $orderNotificationCounts['sale'] ?? 0 }}</span>)
                            </span>
                        </div>
                        <div class="stat-value">
                            {{ _rz($stats['total_saleorder_qty'] ?? 0) }}
                        </div>
                        <small class="text-muted">KGs</small>
                    </div>

                    <div class="stat-icon stat-orange">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                </div>
            </a>
        </div>
    </div>

    {{-- ==========================================
        2. MAIN KPI CARDS
    =========================================== --}}
    <div class="row g-3 mb-4">

        {{-- RM Stock --}}
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="dashboard-stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">RM Stock</div>
                        <div class="stat-value">
                            {{ _rz($stats['remaining_qty'] ?? 0) }}
                        </div>
                        <small class="text-muted">KGs</small>
                    </div>

                    <div class="stat-icon stat-blue">
                        <i class="fas fa-dolly"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- FS Stock --}}
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="dashboard-stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">FS Stock</div>
                        <div class="stat-value">
                            {{ number_format($stats['today_material_sent'] ?? 0) }}
                        </div>
                        <small class="text-muted">KGs</small>
                    </div>

                    <div class="stat-icon stat-green">
                        <i class="fas fa-box-open"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- Total Scrap --}}
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="dashboard-stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Scrap</div>
                        <div class="stat-value">
                            {{ _rz($stats['total_scrap'] ?? 0) }}
                        </div>
                        <small class="text-muted">KGs</small>
                    </div>

                    <div class="stat-icon stat-purple">
                        <i class="fas fa-dumpster"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- ==========================================
        3. MATERIAL MOVEMENT CARDS
    =========================================== --}}
    <div class="row g-3 mb-4">

        {{-- Material Sent Today --}}
        {{-- <div class="col-12 col-sm-6 col-xl-3">
            <div class="dashboard-stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Material Sent Today</div>
                        <div class="stat-value">
                            {{ number_format((float)($stats['today_material_sent'] ?? 0), 3) }}
                        </div>
                        <small class="text-muted">
                            Sum of material_send_for_work
                        </small>
                    </div>

                    <div class="stat-icon stat-orange">
                        <i class="fas fa-dolly"></i>
                    </div>
                </div>
            </div>
        </div> --}}

        {{-- Material Received Today --}}
        {{-- <div class="col-12 col-sm-6 col-xl-3">
            <div class="dashboard-stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Material Received Today</div>
                        <div class="stat-value">
                            {{ number_format((float)($stats['today_received_qty'] ?? 0), 3) }}
                        </div>
                        <small class="text-muted">
                            Sum of received_qty
                        </small>
                    </div>

                    <div class="stat-icon stat-green">
                        <i class="fas fa-boxes-stacked"></i>
                    </div>
                </div>
            </div>
        </div> --}}

        {{-- Monthly Invoice Amount --}}
        {{-- <div class="col-12 col-sm-6 col-xl-3">
            <div class="dashboard-stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Monthly Invoice Amount</div>
                        <div class="stat-value">
                            ₹{{ number_format((float)($stats['monthly_invoice_amount'] ?? 0), 2) }}
                        </div>
                        <small class="text-muted">Current month</small>
                    </div>

                    <div class="stat-icon stat-purple">
                        <i class="fas fa-indian-rupee-sign"></i>
                    </div>
                </div>
            </div>
        </div> --}}

        {{-- Monthly Invoice Count --}}
        {{-- <div class="col-12 col-sm-6 col-xl-3">
            <div class="dashboard-stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Monthly Invoices</div>
                        <div class="stat-value">
                            {{ number_format($stats['monthly_invoice_count'] ?? 0) }}
                        </div>
                        <small class="text-muted">Invoices this month</small>
                    </div>

                    <div class="stat-icon stat-cyan">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                </div>
            </div>
        </div> --}}

    </div>

    {{-- ==========================================
        4. CHART SECTION
    =========================================== --}}

    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="dashboard-panel">

                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div>
                        <div class="dashboard-panel-title">Order Report</div>
                        <div class="text-muted small">
                            Current range:
                            {{ $personalFilters['order_report']['from'] && $personalFilters['order_report']['to']
                                ? $personalFilters['order_report']['from'] . ' - ' . $personalFilters['order_report']['to']
                                : $dashboardRangeLabel }}
                        </div>
                    </div>
                    <div>
                        @include('dashboard.partials.date-filter', [
                            'sectionKey' => 'order_report'
                        ])
                    </div>
                </div>                

                {{-- Order Report Chart Data --}}
                <div id="orderReportChartData"
                    data-sale="{{ $orderReport['sale_quantity'] ?? 0 }}"
                    data-purchase="{{ $orderReport['purchase_quantity'] ?? 0 }}"
                    data-dispatch="{{ $orderReport['dispatch_quantity'] ?? 0 }}">
                </div>

                <div class="mt-4" style="height:350px;">
                    <canvas id="orderReportChart"></canvas>
                </div>

            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        {{-- Material & Production Chart --}}
        <div class="col-12 col-xl-8">
            <div class="dashboard-panel">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <div class="dashboard-panel-title">
                            Material & Production Overview
                        </div>

                        <div class="dashboard-panel-subtitle">
                            {{ $dashboardRangeLabel }} performance
                        </div>
                    </div>
                </div>

                {{-- Chart Data --}}
                <div id="materialProductionChartData"
                    data-labels='@json($chartLabels ?? [])'
                    data-material-sent='@json($chartMaterialSent ?? [])'
                    data-finished-production='@json($chartFinishedProduction ?? [])'>
                </div>

                <div style="height:310px;position:relative;">
                    <canvas id="materialProductionChart"></canvas>
                </div>

            </div>
        </div>

        {{-- User Profile --}}
        <div class="col-12 col-xl-4">
            <div class="dashboard-panel">
                <div class="dashboard-panel-title mb-3">
                    My Profile
                </div>

                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="dashboard-avatar">
                        {{ $userInitial }}
                    </div>

                    <div>
                        <h6 class="mb-1 fw-bold">
                            {{ $userName ?: ($user->username ?? 'User') }}
                        </h6>

                        <div class="text-muted small">
                            {{ $user->role->name ?? $user->role->short_name ?? 'User' }}
                        </div>

                        <span class="badge bg-success mt-1">
                            {{ ($user->status ?? 0) == 1 ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                </div>

                <hr>

                <div class="mb-3">
                    <small class="text-muted d-block mb-1">Username</small>
                    <div class="fw-semibold">
                        {{ $user->username ?? 'N/A' }}
                    </div>
                </div>

                <div class="mb-3">
                    <small class="text-muted d-block mb-1">Email Address</small>
                    <div class="fw-semibold text-break">
                        {{ $user->email ?? 'N/A' }}
                    </div>
                </div>

                <div class="mb-3">
                    <small class="text-muted d-block mb-1">Phone Number</small>
                    <div class="fw-semibold">
                        {{ $user->phone_number ?? 'N/A' }}
                    </div>
                </div>

                <div class="mb-3">
                    <small class="text-muted d-block mb-1">Address</small>
                    <div class="fw-semibold">
                        {{ $user->address ?? 'N/A' }}
                    </div>
                </div>

                @if(Route::has('profile.edit'))
                    <a href="{{ route('profile.edit') }}"
                       class="btn btn-outline-primary btn-sm w-100 mt-2">
                        <i class="fas fa-user-edit me-1"></i>
                        Edit Profile
                    </a>
                @endif
            </div>
        </div>

    </div>

    @php
        $listingSections = [
            ['filterKey' => 'buyers', 'title' => 'Top Buyers', 'subtitle' => 'Sale order quantity by customer', 'rows' => $topBuyers, 'name' => 'company_name', 'quantity' => 'quantity_tons', 'quantityLabel' => 'Sale Quantity (Tons)'],
            ['filterKey' => 'suppliers', 'title' => 'Top Suppliers', 'subtitle' => 'Purchased quantity by supplier', 'rows' => $topSuppliers, 'name' => 'company_name', 'quantity' => 'quantity_tons', 'quantityLabel' => 'Purchase Quantity (Tons)'],
            ['filterKey' => 'sale_products', 'title' => 'Top Sale Products', 'subtitle' => 'Sale order quantity by product', 'rows' => $topSaleProducts, 'name' => 'product_name', 'quantity' => 'quantity_tons', 'quantityLabel' => 'Sold Quantity (Tons)'],
            ['filterKey' => 'underrate_products', 'title' => 'Top Underrate Products', 'subtitle' => 'Sale rate compared with purchase rates linked to the same sale order and grade', 'rows' => $topUnderrateProducts, 'underrate' => true],
        ];
    @endphp

    <div class="row g-3 mb-4">
        @foreach ($listingSections as $section)
            <div class="col-6">
                <div class="dashboard-panel">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <div class="dashboard-panel-title">{{ $section['title'] }}</div>
                            <div class="dashboard-panel-subtitle">{{ $section['subtitle'] }}</div>
                        </div>
                        <div class="text-muted small">
                            {{-- Current range: --}}
                            {{ $personalFilters[$section['filterKey']]['from'] && $personalFilters[$section['filterKey']]['to']
                                ? $personalFilters[$section['filterKey']]['from'] . ' - ' . $personalFilters[$section['filterKey']]['to']
                                : $dashboardRangeLabel }}
                        </div>
                    </div>
                    <details class="mt-2">
                        <summary class="btn btn-sm btn-outline-dark"><i class="fas fa-filter me-1"></i></summary>

                        <div class="mt-3">
                            @include('dashboard.partials.date-filter', [
                                'sectionKey' => $section['filterKey']
                            ])
                        </div>
                    </details>
                    {{-- @include('dashboard.partials.date-filter', ['sectionKey' => $section['filterKey']]) --}}

                    <div class="table-responsive mt-3">
                        <table class="table dashboard-table table-hover mb-0">
                            <thead>
                                @if (!empty($section['underrate']))
                                    <tr>
                                        <th>#</th>
                                        <th>Product</th>
                                        <th>Sale Rate</th>
                                        <th>Purchase Rate</th>
                                        <th>Rate Difference</th>
                                    </tr>
                                @else
                                    <tr>
                                        <th>#</th>
                                        <th>{{ str_contains($section['title'], 'Buyers') ? 'Customer' : (str_contains($section['title'], 'Suppliers') ? 'Supplier' : 'Product') }}</th>
                                        <th class="text-end">{{ $section['quantityLabel'] }}</th>
                                    </tr>
                                @endif
                            </thead>
                            <tbody>
                                @forelse ($section['rows'] as $index => $row)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ data_get($row, !empty($section['underrate']) ? 'product_name' : $section['name']) ?? 'N/A' }}</td>
                                        @if (!empty($section['underrate']))
                                            <td>{{ number_format((float) $row->sale_rate, 3) }}</td>
                                            <td>{{ number_format((float) $row->purchase_rate, 3) }}</td>
                                            <td class="{{ $row->rate_difference < 0 ? 'text-danger fw-semibold' : '' }}">{{ number_format((float) $row->rate_difference, 3) }}</td>
                                        @else
                                            <td class="text-end">{{ number_format((float) $row->{$section['quantity']}, 3) }} Tons</td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ !empty($section['underrate']) ? 5 : 3 }}" class="text-center py-4 text-muted">
                                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                            No records found for this date range.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ==========================================
        5. RECENT WEIGHBRIDGE TRANSACTIONS
    =========================================== --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="dashboard-panel">

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <div>
                        <div class="dashboard-panel-title">
                            Recent Weighbridge Transactions
                        </div>

                        <div class="dashboard-panel-subtitle">
                            Latest 10 weighbridge records
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3 mt-2 mt-md-0">

                    <form id="weighbridge-filter-form" method="GET" action="{{ route('dashboard') }}"
                        class="d-flex flex-wrap align-items-center gap-3">
                        @foreach ($universalFilter as $name => $value)
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endforeach
                        @foreach ($personalFilterKeys as $filterKey)
                            @if ($personalFilters[$filterKey]['from'])
                                <input type="hidden" name="{{ $filterKey }}_from" value="{{ $personalFilters[$filterKey]['from'] }}">
                                <input type="hidden" name="{{ $filterKey }}_to" value="{{ $personalFilters[$filterKey]['to'] }}">
                            @endif
                        @endforeach

                        <label class="d-flex align-items-center gap-1 mb-0">
                            <input type="radio" name="weighbridge_filter" value="all" @checked($weighbridgeFilter === 'all')>
                            <span>All</span>
                        </label>

                        <label class="d-flex align-items-center gap-1 mb-0">
                            <input type="radio" name="weighbridge_filter" value="in" @checked($weighbridgeFilter === 'in')>
                            <span>Material IN</span>
                        </label>

                        <label class="d-flex align-items-center gap-1 mb-0">
                            <input type="radio" name="weighbridge_filter" value="out" @checked($weighbridgeFilter === 'out')>
                            <span>Material OUT</span>
                        </label>
                    </form>

                    @if(Route::has('weights.index'))
                        <a href="{{ route('weights.index') }}"
                            class="btn btn-sm btn-outline-primary">
                            View All
                            <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    @endif

                </div>

                    {{-- @if(Route::has('weights.index'))
                        <a href="{{ route('weights.index') }}" class="btn btn-sm btn-outline-primary mt-2 mt-md-0">
                            View All
                            <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    @endif --}}
                </div>

                <div class="table-responsive">
                    <table class="table dashboard-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Token No.</th>
                                <th>Vehicle No.</th>
                                <th>Customer</th>
                                <th>First Weight</th>
                                <th>Second Weight</th>
                                <th>Material Weight</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($recentTransactions as $index => $transaction)

                                @php
                                    $status = $transaction->transaction_status ?? 'Pending';

                                    $statusClass = match($status) {
                                        'Unloaded' => 'status-unloaded',
                                        'Weighed' => 'status-weighed',
                                        'In Weighing' => 'status-in-weighing',
                                        default => 'status-pending',
                                    };
                                @endphp

                                <tr>
                                    <td>{{ $index + 1 }}</td>

                                    <td>
                                        {{ $transaction->created_at ? _dt($transaction->created_at) : 'N/A' }}
                                    </td>

                                    <td>
                                        <span class="fw-semibold">
                                            {{ $transaction->tokenno ?? 'N/A' }}
                                        </span>
                                    </td>

                                    <td>
                                        <span class="fw-semibold">
                                            {{ $transaction->truckno ?? 'N/A' }}
                                            {{ $transaction->formlist ?? 'N/A' }}
                                        </span>
                                    </td>

                                    <td>
                                        {{ $transaction->company_name ?? 'N/A' }}
                                    </td>

                                    <td>
                                        {{ $transaction->first_weight ?? 'N/A' }}
                                    </td>

                                    <td>
                                        {{ $transaction->second_weight ?? 'N/A' }}
                                    </td>

                                    <td>
                                        {{ is_numeric($transaction->material_weight ?? null)
                                            ? number_format((float)$transaction->material_weight, 3)
                                            : ($transaction->material_weight ?? 'N/A') }}
                                    </td>

                                    <td>
                                        <span class="status-badge {{ $statusClass }}">
                                            {{ $status }}
                                        </span>
                                    </td>
                                </tr>

                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                        No recent transactions found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

    {{-- ==========================================
        6. FOOTER
    =========================================== --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center py-3">
        <small class="text-muted">
            © {{ date('Y') }} TTC Robotronics. All rights reserved.
        </small>

        <small class="text-muted">
            Steel Industry ERP Dashboard
        </small>
    </div>

</div>

@endsection


{{-- CHART JS --}}
@push('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {

    const periodSelect = document.getElementById('dashboard-period');
    const customDateFields = document.querySelectorAll('[data-custom-date]');

    const updateCustomDateFields = function () {
        const isCustom = periodSelect && periodSelect.value === 'custom';

        customDateFields.forEach(function (field) {
            field.classList.toggle('d-none', !isCustom);

            const input = field.querySelector('input');
            if (input) {
                input.required = isCustom;
            }
        });
    };

    if (periodSelect) {
        periodSelect.addEventListener('change', updateCustomDateFields);
        updateCustomDateFields();
    }

    document.querySelectorAll('.dashboard-date-filter form, .dashboard-panel form').forEach(function (form) {
        form.addEventListener('submit', function () {
            form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                button.disabled = true;

                const spinner = button.querySelector('.spinner-border');
                if (spinner) {
                    spinner.classList.remove('d-none');
                }
            });
        });
    });

    const weighbridgeFilterForm = document.getElementById('weighbridge-filter-form');

    if (weighbridgeFilterForm) {
        weighbridgeFilterForm.querySelectorAll('input[name="weighbridge_filter"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                weighbridgeFilterForm.submit();
            });
        });
    }

    let orderNotificationRequest = null;
    let orderNotificationPolling = null;

    function updateOrderNotification(type, count) {
        if (!Number.isSafeInteger(count) || count < 0) {
            console.error('Received an invalid order notification count.');
            return;
        }

        const card = document.querySelector('[data-order-card="' + type + '"]');
        const badge = document.querySelector('[data-order-notification="' + type + '"]');
        const badgeCount = badge ? badge.querySelector('[data-order-notification-count]') : null;

        if (!card || !badge || !badgeCount) {
            console.error('Order notification elements are missing from the dashboard.');
            return;
        }

        badgeCount.textContent = String(count);
        badge.hidden = count === 0;
        badge.setAttribute('aria-label', 'NEW (' + count + ')');
        card.classList.toggle('is-notifying', count > 0);
    }

    function refreshOrderNotifications() {
        if (document.hidden || orderNotificationRequest) {
            return;
        }

        orderNotificationRequest = $.ajax({
            url: @json(route('dashboard.order-notifications')),
            method: 'GET',
            dataType: 'json'
        }).done(function (counts) {
            if (!counts || typeof counts !== 'object') {
                console.error('Received an invalid order notification response.');
                return;
            }

            updateOrderNotification('purchase', counts.purchase);
            updateOrderNotification('sale', counts.sale);
        }).fail(function (xhr, status, error) {
            if (status !== 'abort') {
                console.error('Unable to refresh order notifications.', error || status);
            }
        }).always(function () {
            orderNotificationRequest = null;
        });
    }

    orderNotificationPolling = window.setInterval(refreshOrderNotifications, 5000);
    document.addEventListener('visibilitychange', refreshOrderNotifications);
    window.addEventListener('pagehide', function () {
        window.clearInterval(orderNotificationPolling);
        if (orderNotificationRequest) {
            orderNotificationRequest.abort();
            orderNotificationRequest = null;
        }
    }, { once: true });

});
</script>

@endpush
