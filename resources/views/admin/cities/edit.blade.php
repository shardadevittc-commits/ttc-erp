@extends('layouts.adminlayout')
@section('content')

<div class="header-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-6 col-7"><div class="left_area"><h6>Manage Cities</h6></div></div>
            <div class="col-lg-6 col-5 text-end">
                <a href="{{ route('admin.cities') }}" class="btn btn-default"><i class="fas fa-angle-left"></i> Back</a>
            </div>
        </div>
    </div>
</div>

<div class="content_area">
    <div class="container-xxl flex-grow-1 container-p-y">
        @include('admin.partials.flash_messages')
        <div class="card">
            <h5 class="card-header">Update City</h5>
            <div class="card-body">
                <form action="{{ route('admin.cities.edit', ['id' => $city->id]) }}" method="POST" class="form-validation">
                    @csrf
                    <div class="mb-3">
                        <label for="state_id" class="form-label">State <span class="text-danger">*</span></label>
                        <select id="state_id" name="state_id" class="form-select select2 @error('state_id') is-invalid @enderror" required>
                            <option value="">Select a state</option>
                            @foreach($states as $state)
                                <option value="{{ $state->id }}" @selected((string) old('state_id', $city->state_id) === (string) $state->id)>
                                    {{ $state->name }} ({{ $state->country?->name ?? 'Unknown country' }})
                                </option>
                            @endforeach
                        </select>
                        @error('state_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="name" class="form-label">City Name <span class="text-danger">*</span></label>
                        <input id="name" type="text" name="name" maxlength="150" value="{{ old('name', $city->name) }}" class="form-control @error('name') is-invalid @enderror" placeholder="Enter city name" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label d-block">Status</label>
                        <input type="hidden" name="status" value="0">
                        <div class="form-check form-switch">
                            <input type="checkbox" name="status" class="form-check-input" id="status" value="1" @checked((string) old('status', $city->status ? '1' : '0') === '1')>
                            <label class="form-check-label" for="status">Active</label>
                        </div>
                        @error('status')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a href="{{ route('admin.cities') }}" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update City</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
