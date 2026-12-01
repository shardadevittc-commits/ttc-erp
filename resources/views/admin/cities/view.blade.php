@extends('layouts.adminlayout')
@section('content')

<div class="header-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-6 col-7"><div class="left_area"><h6>City Details</h6></div></div>
            <div class="col-lg-6 col-5 text-end">
                <a href="{{ route('admin.cities.edit', ['id' => $cities->id]) }}" class="btn btn-default"><i class="far fa-edit"></i> Edit</a>
                <a href="{{ route('admin.cities') }}" class="btn btn-default ms-1"><i class="far fa-angle-left"></i> Back</a>
            </div>
        </div>
    </div>
</div>

<div class="content_area">
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><h5 class="mb-0">City Information</h5></div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <tbody>
                                <tr><th>ID</th><td>{{ $cities->id }}</td></tr>
                                <tr><th>Country</th><td>{{ $cities->state?->country?->name ?? '-' }}</td></tr>
                                <tr><th>State</th><td>{{ $cities->state?->name ?? '-' }}</td></tr>
                                <tr><th>City</th><td>{{ $cities->name }}</td></tr>
                                <tr><th>Status</th><td>{{ $cities->status ? 'Active' : 'Inactive' }}</td></tr>
                                <tr><th>Created</th><td>{{ $cities->created_at ? _dt($cities->created_at) : '-' }}</td></tr>
                                <tr><th>Updated</th><td>{{ $cities->updated_at ? _dt($cities->updated_at) : '-' }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
