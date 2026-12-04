@extends('layouts.app')

@section('title', 'Compliance Report Listing')

@section('content')

<style>
.compliance-dashboard {
    padding: 30px;
    background: #f5f7fb;
    min-height: 100vh;
    color: #172033;
}

.stat-card, .filter-card, .table-card {
    background: #fff;
    border: 1px solid #e8edf4;
    border-radius: 14px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,.03);
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin: 25px 0;
}

.stat-label {
    color: #64748b;
    font-size: 13px;
    margin-bottom: 8px;
}

.stat-value {
    font-size: 28px;
    font-weight: 800;
}

.page-title {
    font-size: 28px;
    font-weight: 800;
}

.filter-grid {
    display: grid;
    grid-template-columns: 1fr auto auto;
    gap: 12px;
}

.form-control {
    height: 43px;
    border-radius: 8px;
}

.filter-button {
    border: 0;
    padding: 0 22px;
    border-radius: 8px;
    background: #2563eb;
    color: white;
    font-weight: 600;
}

.table-card {
    padding: 0;
    overflow: hidden;
}

.table-heading {
    padding: 20px;
    border-bottom: 1px solid #e8edf4;
}

.table-responsive {
    width: 100%;
}

.report-table {
    min-width: 1000px;
    margin: 0;
}

.report-table th {
    background: #f8fafc;
    color: #64748b;
    font-size: 12px;
    padding: 15px;
    white-space: nowrap;
}

.report-table td {
    padding: 15px;
    font-size: 13px;
    vertical-align: middle;
    white-space: nowrap;
}

.report-table tbody tr:hover {
    background: #f8fafc;
}

.work-order {
    color: #2563eb;
    font-weight: 700;
}

.customer-name {
    font-weight: 600;
    color: #172033;
}

.product-name {
    font-weight: 600;
}

.table-footer {
    padding: 18px;
    border-top: 1px solid #e8edf4;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.pagination {
    margin: 0;
}
.status-badge {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.status-pending {
    background: #fff7ed;
    color: #c76b08;
    border: 1px solid #fed7aa;
}

.status-approved {
    background: #ecfdf3;
    color: #15803d;
    border: 1px solid #bbf7d0;
}

.action-button {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 12px;
    border-radius: 8px;
    background: #eff6ff;
    color: #2563eb;
    text-decoration: none;
    font-size: 12px;
    font-weight: 700;
}

@media(max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .filter-grid {
        grid-template-columns: 1fr;
    }

    .compliance-dashboard {
        padding: 15px;
    }
}

@media(max-width: 450px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="compliance-dashboard">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

        <div>
            <h1 class="page-title">Compliance Reports</h1>

            <p class="text-muted">
                Manage and track all customer compliance reports
            </p>
        </div>

        <div class="text-muted">
            <i class="bi bi-calendar3"></i>
            {{ now()->format('d M Y') }}
        </div>

    </div>

    {{-- Statistics --}}
    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-label">Total Reports</div>
            <div class="stat-value">{{ $totalReports }}</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Filtered Reports</div>
            <div class="stat-value">{{ $filteredReports }}</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Total Customers</div>
            <div class="stat-value">{{ $customersCount }}</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Total Grades</div>
            <div class="stat-value">{{ $gradesCount }}</div>
        </div>

    </div>

    {{-- Search --}}
    <div class="filter-card">

        <form method="GET"
              action="{{ route('saleOrders.compliance-report-listing') }}"
              class="filter-grid">

            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Search customer, PO, SO, grade, size or heat number..."
                value="{{ request('search') }}"
            >

            <button type="submit" class="filter-button">
                <i class="bi bi-search"></i>
                Search
            </button>

            <a href="{{ route('saleOrders.compliance-report-listing') }}"
               class="btn btn-secondary">
                Reset
            </a>

        </form>

    </div>

    {{-- Report Table --}}
    <div class="table-card">

        <div class="table-heading">

            <h5 class="mb-1">
                All Compliance Reports
            </h5>

            <small class="text-muted">
                Compliance report list
            </small>

        </div>

        <div class="table-responsive">

            <table class="table report-table">

                <thead>
                    <tr>
                        <th>Sr. No.</th>
                        <th>Work Process ID</th>
                        <th>Customer</th>
                        <th>PO No.</th>
                        <th>SO No.</th>
                        <th>Product Name</th>
                        <th>Material Send For Work</th>
                        <th>Grade</th>
                        <th>Size</th>
                        <th>Heat No.</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($reports as $key => $report)

                    <tr>
                        <td>{{ $reports->firstItem() + $key }}</td>

                        <td>
                            WP-{{ $report->id }}
                        </td>

                        <td>
                            {{ $report->company_name ?? 'N/A' }}
                        </td>

                        <td>
                            {{ $report->purchase_order_id ?? 'N/A' }}
                        </td>

                        <td>
                            {{ $report->sale_order_id ?? 'N/A' }}
                        </td>

                        <td>
                            {{ $report->product_name ?? 'N/A' }}
                        </td>

                        <td>
                            {{ $report->material_send_for_work ?? 'N/A' }}
                        </td>

                        <td>
                            {{ $report->grade_name ?? 'N/A' }}
                        </td>

                        <td>
                            {{ $report->size_name ?? 'N/A' }}
                        </td>

                        <td>
                            {{ $report->heat_no ?? 'N/A' }}
                        </td>

                        {{-- Status --}}
                        <td>
                            @if($report->status == 2)

                                <span class="status-badge status-pending">
                                    <i class="bi bi-hourglass-split"></i>
                                    Pending
                                </span>

                            @elseif($report->status == 1)

                                <span class="status-badge status-approved">
                                    <i class="bi bi-check-circle-fill"></i>
                                    Approved
                                </span>

                            @else

                                <span class="status-badge">
                                    N/A
                                </span>

                            @endif
                        </td>

                        {{-- Action --}}
                        <td>

                            @if($report->status == 1)

                                <a href="{{ url('/compliance-report/'.$report->id) }}" class="action-button">
                                    <i class="bi bi-file-earmark-text"></i>
                                    Generated Report
                                </a>

                            @elseif($report->status == 2)

                                <span class="text-warning">
                                    Pending
                                </span>

                            @else

                                <span class="text-muted">N/A</span>

                            @endif

                        </td>

                    </tr>

                    @empty

                    <tr>
                        <td colspan="11" class="text-center">
                            No records found
                        </td>
                    </tr>

                    @endforelse
                </tbody>

            </table>

        </div>

        {{-- Pagination --}}
        <div class="table-footer">

            <div class="text-muted small">

                @if($reports->total() > 0)

                    Showing {{ $reports->firstItem() }}
                    to {{ $reports->lastItem() }}
                    of {{ $reports->total() }} entries

                @else

                    Showing 0 entries

                @endif

            </div>

            <div>
                {{ $reports->links() }}
            </div>

        </div>

    </div>

</div>

@endsection
