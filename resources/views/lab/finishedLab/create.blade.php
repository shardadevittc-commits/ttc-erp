@extends('layouts.app')

@section('title', 'Enter Finished Lab | TTC Robotronics')

@section('content')
{{-- <div class="page-header">
    <div class="page-header__inner">
        <div class="page-header__content">
            <div class="page-header__title">
                <h6>Enter Finished Lab</h6>
            </div>
        </div>
    </div>
</div> --}}

{{-- <div class="mb-3">
    <a href="{{ route('lab.finished.index', $initialLab) }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Finished Lab
    </a>
</div> --}}

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach(collect($errors->all())->unique() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Production Details</h5>
        <div>
            <a href="{{ route('lab.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Lab
            </a>
            <a href="{{ route('lab.finished.index', $initialLab) }}" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Finished Lab
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3"><strong>Initial Lab ID:</strong> {{ $initialLab->id }}</div>
            <div class="col-md-3"><strong>Work Order Process:</strong> {{ $workOrderProcess->id }}</div>
            <div class="col-md-3"><strong>Sale Order Item:</strong> {{ $workOrderProcess->saleOrderItem?->product?->product_name ?? '-' }}</div>
            <div class="col-md-3"><strong>Production Status:</strong> {{ ucfirst(str_replace('_', ' ', $workOrderProcess->status)) }}</div>
            <div class="col-md-3"><strong>Material Sent:</strong> {{ number_format((float) $workOrderProcess->material_send_for_work, 3) }} {{ $materialUnit }}</div>
            <div class="col-md-3"><strong>Total Received:</strong> {{ number_format($receivedQty, 3) }} {{ $receivedUnit }}</div>
            <div class="col-md-3"><strong>Customer:</strong> {{ $purchaseOrderItem->customer?->company_name ?? '-' }}</div>
            <div class="col-md-3"><strong>Grade:</strong> {{ $purchaseOrderItem->grade?->grade ?? '-' }}</div>
            <div class="col-md-3"><strong>Finished Material Weight:</strong> {{ number_format((float) $workOrderProcess->material_send_for_work, 3) }} {{ $materialUnit }}</div>
        </div>
    </div>
</div>

<form
    id="finishedLabForm"
    method="POST"
    action="{{ route('lab.finished.store', [$initialLab->id, $workOrderProcess->id]) }}">
    @csrf

    @php
        $propertyGroups = collect($properties)->unique('property_key')->groupBy('category_name');
        $fieldIndex = 0;
    @endphp

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Finished Lab Test Values</h5></div>
        <div class="card-body">
            <div class="alert alert-danger d-none" id="finishedLabClientError" role="alert"></div>
            @if($propertyGroups->isNotEmpty())
                <div class="row g-3 mb-2">
                    <div class="col-12">
                        <div class="lab-property-values fw-bold">
                            <span>Min</span>
                            <span>Max</span>
                            <span>Actual</span>
                            <span>Final</span>
                        </div>
                    </div>
                </div>
            @endif

            @forelse($propertyGroups as $group)
                <div class="lab-section-title mb-3">
                    {{ $group->first()['category_name'] ?? 'Other' }}
                </div>
                <div class="row g-3 mb-4">
                    @foreach($group as $property)
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="lab-property">
                                <div class="lab-property-label">
                                    {{ $property['property_name'] }}
                                    @if($property['unit'])
                                        ({{ $property['unit'] }})
                                    @endif
                                </div>
                                <div class="lab-property-values">
                                    <span>{{ $property['min_value'] ?? 'Min' }}</span>
                                    <span>{{ $property['max_value'] ?? 'Max' }}</span>
                                    <span>{{ $property['actual_value'] ?? '-' }}</span>
                                    <span class="p-1">
                                        <input
                                            type="hidden"
                                            name="values[{{ $fieldIndex }}][property_key]"
                                            value="{{ $property['property_key'] }}">
                                        <input
                                            type="{{ $property['numeric'] ? 'number' : 'text' }}"
                                            @if($property['numeric']) step="any" min="0" @endif
                                            class="lab-actual-input lab-final-input"
                                            name="values[{{ $fieldIndex }}][final_value]"
                                            value="{{ old('values.' . $fieldIndex . '.final_value') }}"
                                            placeholder="Final">
                                    </span>
                                </div>
                            </div>
                        </div>
                        @php $fieldIndex++; @endphp
                    @endforeach
                </div>
            @empty
                <div class="alert alert-warning">No grade properties are configured for this lab.</div>
            @endforelse

            @if($fieldIndex > 0)
                <div class="text-end">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i> Save Finished Lab
                    </button>
                </div>
            @endif
        </div>
    </div>
</form>

<style>
    .lab-section-title {
        background: #fff;
        padding: 12px 14px;
        font-size: 16px;
        font-weight: 600;
        color: #202832;
        border-left: 3px solid #0d6efd;
    }
    .lab-property-label {
        font-size: 13px;
        font-weight: 500;
        color: #303b47;
        margin-bottom: 8px;
    }
    .lab-property-values {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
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
</style>
<script>
    const finishedLabForm = document.getElementById('finishedLabForm');
    const finishedLabClientError = document.getElementById('finishedLabClientError');

    finishedLabForm.addEventListener('submit', function (event) {
        const emptyFinalInput = Array.from(
            finishedLabForm.querySelectorAll('.lab-final-input')
        ).find(input => input.value.trim() === '');

        if (emptyFinalInput) {
            event.preventDefault();
            finishedLabClientError.textContent = 'Enter a Final value for every lab test property.';
            finishedLabClientError.classList.remove('d-none');
            emptyFinalInput.focus();
            return;
        }

        finishedLabClientError.classList.add('d-none');
        finishedLabClientError.textContent = '';
    });

    finishedLabForm.querySelectorAll('.lab-final-input').forEach(input => {
        input.addEventListener('input', function () {
            finishedLabClientError.classList.add('d-none');
            finishedLabClientError.textContent = '';
        });
    });
</script>
@endsection
