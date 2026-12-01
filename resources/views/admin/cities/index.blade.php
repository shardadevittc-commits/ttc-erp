@extends('layouts.adminlayout')
@section('content')

<div class="header-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-6 col-7">
                <div class="left_area"><h6>Manage Cities</h6></div>
            </div>
            <div class="col-lg-6 col-5">
                <div class="right_area text-right filter-dropdown">
                    @if($type !== 'trash')
                        <a href="{{ route('admin.cities.add') }}" class="btn btn-default me-1">New</a>
                    @endif
                    @include('admin.cities.filters')
                </div>
            </div>
        </div>

        @if($trashCount > 0 || $type === 'trash')
            <div class="row">
                <div class="col-12 mt-2">
                    <a href="{{ route('admin.cities') }}" class="btn btn-default {{ $type === null ? 'active' : '' }} me-1">All</a>
                    <a href="{{ route('admin.cities.trash') }}" class="btn btn-default {{ $type === 'trash' ? 'active' : '' }} me-1">Trash ({{ $trashCount }})</a>
                    @if($trashCount > 0)
                        <form action="{{ route('admin.cities.emptyTrash') }}" method="POST" class="d-inline" onsubmit="return confirm('Permanently delete all cities in trash?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Empty Trash</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>

<div class="content_area">
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="row">
            <div class="col-12">
                @include('admin.partials.flash_messages')
                <div class="card listing-block ajax-listing-loop">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div class="heading"><h5 class="mb-0">Cities Listing</h5></div>
                        <div class="actions d-flex align-items-center gap-2">
                            <div class="input-group input-group-merge">
                                <span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
                                <input type="search" class="form-control listing-search" placeholder="Search cities..." value="{{ $search }}" aria-label="Search cities">
                            </div>
                            <div class="dropdown">
                                <button type="button" class="btn btn-default dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Bulk actions</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    @if($type === 'trash')
                                        <li><a class="dropdown-item" href="javascript:;" onclick="bulk_actions('{{ route('admin.cities.bulkActions', ['action' => 'restore']) }}', 'restore');">Restore selected</a></li>
                                        <li><a class="dropdown-item text-danger" href="javascript:;" onclick="bulk_actions('{{ route('admin.cities.bulkActions', ['action' => 'trash_delete']) }}', 'trash_delete');">Delete permanently</a></li>
                                    @else
                                        <li><a class="dropdown-item" href="javascript:;" onclick="bulk_actions('{{ route('admin.cities.bulkActions', ['action' => 'active']) }}', 'active');">Publish</a></li>
                                        <li><a class="dropdown-item" href="javascript:;" onclick="bulk_actions('{{ route('admin.cities.bulkActions', ['action' => 'inactive']) }}', 'inactive');">Unpublish</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item text-danger" href="javascript:;" onclick="bulk_actions('{{ route('admin.cities.bulkActions', ['action' => 'delete']) }}', 'delete');">Move to trash</a></li>
                                    @endif
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="listing-loading d-none px-3 py-2" role="status" aria-live="polite">Loading cities...</div>
                    <div class="listing-error d-none alert alert-danger m-3" role="alert"></div>
                    <div class="card-body p-0">
                        <div class="table-responsive text-nowrap">
                            <table class="table listing-table">
                                <thead class="thead-light">
                                    <tr>
                                        <th width="5%">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input mark_all" id="mark_all">
                                                <label class="form-check-label" for="mark_all"></label>
                                            </div>
                                        </th>
                                        @foreach([
                                            'id' => 'ID',
                                            'country.name' => 'Country',
                                            'state.name' => 'State',
                                            'name' => 'City',
                                            'status' => 'Status',
                                            'created_at' => 'Created',
                                        ] as $field => $label)
                                            <th class="sort">
                                                {{ $label }}
                                                <i class="fas {{ $sortBy === $field ? ($sortOrder === 'asc' ? 'fa-sort-down active' : 'fa-sort-up active') : 'fa-sort' }}"
                                                    data-field="{{ $field }}" data-sort="{{ $sortBy === $field ? $sortOrder : 'asc' }}"></i>
                                            </th>
                                        @endforeach
                                        <th>Actions</th>
                                    </tr>
                                    <tr>
                                        <th></th>
                                        <th colspan="6">
                                            <form action="{{ $type === 'trash' ? route('admin.cities.trash') : route('admin.cities') }}" method="GET" class="d-flex align-items-center gap-2 flex-wrap">
                                                <label for="per_page" class="mb-0">Rows:</label>
                                                <select name="per_page" id="per_page" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                                                    @foreach([10, 25, 50, 100] as $limit)
                                                        <option value="{{ $limit }}" @selected(request('per_page', 10) == $limit)>{{ $limit }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="hidden" name="search" value="{{ $search }}">
                                                <input type="hidden" name="sort_by" value="{{ $sortBy }}">
                                                <input type="hidden" name="sort_order" value="{{ $sortOrder }}">
                                            </form>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="list table_listing_body">
                                    @include('admin.cities.listingLoop')
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="listing-pagination px-3 py-2">
                        {!! $listing->links('pagination::bootstrap-5') !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
