
@extends('layouts.app')

@section('title', 'Manage Size Report')

@section('content')




<div class="page-header">
    <div class="page-header__inner">

        <div class="page-header__content">
            <div class="page-header__title">
                <h6>Manage Size Report</h6>
            </div>
        </div>

    </div>

    {{-- Sale Order Filters --}}
    <div class="card">
        <div class="card-body">
            <form action="{{ route('sizeWiseindex') }}" method="GET">

                <div class="row align-items-end">

                    {{-- Customer Filter --}}
                    <div class="col-md-3 mb-3">
                        <label for="customer_id">Customer</label>
                        <select name="customer_id" id="customer_id" class="form-control select2">
                            <option value="">All Customers</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}"
                                    {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                                    {{ $customer->company_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Product Filter --}}
                    <div class="col-md-3 mb-3">
                        <label for="product_id">Product</label>
                        <select name="product_id" id="product_id" class="form-control select2">
                            <option value="">All Products</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}"
                                    {{ request('product_id') == $product->id ? 'selected' : '' }}>
                                    {{ $product->product_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Grade Filter --}}
                    <div class="col-md-2 mb-3">
                        <label for="grade_id">Grade</label>
                        <select name="grade_id" id="grade_id" class="form-control select2">
                            <option value="">All Grades</option>
                            @foreach($grades as $grade)
                                <option value="{{ $grade->id }}"
                                    {{ request('grade_id') == $grade->id ? 'selected' : '' }}>
                                    {{ $grade->grade_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Size Filter --}}
                    <div class="col-md-2 mb-3">
                        <label for="size_id">Size</label>
                        <select name="size_id" id="size_id" class="form-control select2">
                            <option value="">All Sizes</option>
                            @foreach($sizes as $size)
                                <option value="{{ $size->id }}"
                                    {{ request('size_id') == $size->id ? 'selected' : '' }}>
                                    {{ $size->size_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Buttons --}}
                    <div class="col-md-2 mb-3">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i>
                            </button>

                            <a href="{{ route('sizeWiseindex') }}" class="btn btn-secondary">
                                <i class="fas fa-sync-alt"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>


<div class="content_area sale-order-page">

    <div class="flex-grow-1 container-p-y">

       {{--  @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif --}}

        <div class="card listing-block ajax-listing-loop">

            <div class="card-header d-flex justify-content-between align-items-center">

                <h5 class="mb-0">Size Report</h5>

                {{-- <div class="input-group input-group-merge"
                     style="max-width: 320px;">

                    <span class="input-group-text">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>

                    <input type="search"
                           class="form-control listing-search"
                           placeholder="Search sale orders..."
                           value="{{ request('search', '') }}"
                           aria-label="Search size wise">

                </div> --}}

            </div>

            <div class="card-body p-0">

                <div class="listing-loading d-none px-3 py-2"
                     role="status"
                     aria-live="polite">

                    <span class="spinner-border spinner-border-sm"
                          aria-hidden="true"></span>

                    Loading sale orders...

                </div>

                <div class="listing-error d-none alert alert-danger m-3"
                     role="alert">
                </div>

                <div class="table-responsive">

                    <table class="table sale-order-table table-bordered table-xl">

                        <thead class="table-dark">
                            <tr>
                                <th>OR. Date. NO.</th>
                                <th>Dispatched On</th>
                                <th>Party Name</th>
                                <th>Product</th>
                                <th>Size / Grade</th>
                                <th>Ordered Qty.</th>
                                <th>Dispatched Qty.</th>
                                {{-- <th>Pending Qty.</th> --}}
                            </tr>
                        </thead>

                        <tbody class="list table_listing_body">
                            @include('admin.saleOrders.sizeWiseListing.listingLoop')
                        </tbody>

                    </table>

                </div>

                <div class="listing-pagination px-3 py-2">
                    {{ $listing->links('pagination::bootstrap-5') }}
                </div>

            </div>
        </div>

    </div>
</div>

@endsection
