@extends('layouts.app')

@section('title', 'Finished Lab | TTC Robotronics')

@section('content')
{{-- <div class="page-header">
    <div class="page-header__inner">
        <div class="page-header__content">
            <div class="page-header__title">
                <h6>Finished Lab</h6>
            </div>
            <div class="mb-3">
                <a href="{{ route('lab.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Lab
                </a>
            </div>
        </div>
    </div>
</div> --}}


@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Initial Lab Test Details</h5>

        <a href="{{ route('lab.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to Lab
        </a>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-4">
            <div class="col-md-3"><strong>Initial Lab ID:</strong> {{ $initialLab->id }}</div>
            <div class="col-md-3"><strong>PO Item:</strong> {{ $purchaseOrderItem->product?->product_name ?? '-' }}</div>
            <div class="col-md-3"><strong>Customer:</strong> {{ $purchaseOrderItem->customer?->company_name ?? '-' }}</div>
            <div class="col-md-3"><strong>Grade:</strong> {{ $purchaseOrderItem->grade?->grade_name ?? '-' }}</div>
            <div class="col-md-3"><strong>Size:</strong> {{ $purchaseOrderItem->size?->size_name ?? '-' }}</div>
            <div class="col-md-3"><strong>Total Received:</strong> {{ _rz($receivedQty) }} {{ $receivedUnit }}</div>
            <div class="col-md-3"><strong>Finished Lab Quantity:</strong> {{ _rz($finishedQty, 3) }} {{ $receivedUnit }}</div>
            <div class="col-md-3">
                <strong>Initial Lab Status:</strong>
                @if($initialLabComplete)
                    <span class="badge bg-success">Complete</span>
                @else
                    <span class="badge bg-warning text-dark">Incomplete</span>
                @endif
            </div>
        </div>

        {{-- @if(!$initialLabComplete)
            <div class="alert alert-warning">
                Finished Lab entry is unavailable until every Initial Lab value has been saved.
            </div>
        @endif --}}

        {{-- @php
            $propertyGroups = collect($properties)->unique('property_key')->groupBy('category_name');
        @endphp
        @forelse($propertyGroups as $group)
            <div class="lab-section-title mt-3 mb-2">
                {{ $group->first()['category_name'] ?? 'Other' }}
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Property</th>
                            <th>Min</th>
                            <th>Max</th>
                            <th>Initial Lab Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($group as $property)
                            <tr>
                                <td>{{ $property['property_name'] }} {{ $property['unit'] ? '(' . $property['unit'] . ')' : '' }}</td>
                                <td>{{ $property['min_value'] ?? '-' }}</td>
                                <td>{{ $property['max_value'] ?? '-' }}</td>
                                <td>{{ $property['actual_value'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <div class="alert alert-info mb-0">No lab test properties are configured for this grade.</div>
        @endforelse --}}
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">{{-- Production Processes --}}For Finished Lab </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover align-middle">
                <thead>
                    <tr>
                        <th>W.O.ID & Date</th>
                        <th>Sale Order Item</th>
                        <th>Material Sent</th>
                        <th>Production Status</th>
                        <th>Finished Lab Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($processes as $process)
                            {{-- pr($process->toArray()); --}}
                        @php
                            $finishedLab = $process->finishedLabResults->first();
                            $productionComplete = $process->status === 'completed';
                        @endphp
                        <tr>
                            <td>{{ $process->id . ' / ' . _dt($process->created_at) }}</td>
                            <td>{{ $process->saleOrderItem?->product?->product_name ?? '-' }}</td>
                            <td>{{ _rz($process->material_send_for_work) }} {{ $process->material_unit }}</td>
                            <td>
                                <span class="badge {{ $productionComplete ? 'bg-success' : 'bg-secondary' }}">
                                    {{ ucfirst(str_replace('_', ' ', $process->status ?? 'unknown')) }}
                                </span>
                            </td>
                            <td>
                                @if($finishedLab)
                                    <span class="badge bg-success">Completed</span>
                                    <div class="small text-muted mt-1">
                                        {{ _rz($finishedLab->finished_material_weight) }} {{ $process->material_unit }}
                                        (Lab #{{ $finishedLab->id }})
                                    </div>
                                @else
                                    <span class="badge bg-warning text-dark">Pending</span>
                                @endif
                            </td>
                            <td>
                                @if($finishedLab)
                                    <a
                                        href="{{ route('lab.finished.tc', [$finishedLab->id, $process->id]) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-file-alt me-1"></i> View Final TC
                                    </a>
                                @elseif($initialLabComplete && $productionComplete && $process->finished_lab_eligible)
                                    <a
                                        href="{{ route('lab.finished.create', [$initialLab->id, $process->id]) }}"
                                        class="btn btn-sm btn-primary">
                                        <i class="fas fa-vial me-1"></i> Enter Final Lab
                                    </a>
                                @else
                                    <span class="text-muted small">Not eligible</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">No production processes found for this PO item.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .lab-section-title {
        background: #fff;
        padding: 10px 12px;
        font-size: 15px;
        font-weight: 600;
        border-left: 3px solid #0d6efd;
    }
</style>
@endsection
