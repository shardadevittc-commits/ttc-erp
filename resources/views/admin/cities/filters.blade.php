<a href="javascript:;" class="btn btn-default web-filter" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
    <i class="fas fa-filter"></i> Filters
</a>
<div class="dropdown-menu dropdown-menu-end p-3">
    <form action="{{ $type === 'trash' ? route('admin.cities.trash') : route('admin.cities') }}" method="GET" id="filters-form">
        <div class="mb-3">
            <label class="form-label">Created from</label>
            <input class="form-control" type="date" name="created_on[0]" value="{{ request('created_on.0') }}">
        </div>
        <div class="mb-3">
            <label class="form-label">Created to</label>
            <input class="form-control" type="date" name="created_on[1]" value="{{ request('created_on.1') }}">
        </div>
        @if($type !== 'trash')
            <div class="mb-3">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <option value="">All</option>
                    <option value="1" @selected(request('status') === '1')>Active</option>
                    <option value="0" @selected(request('status') === '0')>Inactive</option>
                </select>
            </div>
        @endif
        <input type="hidden" name="search" value="{{ $search }}">
        <input type="hidden" name="sort_by" value="{{ $sortBy }}">
        <input type="hidden" name="sort_order" value="{{ $sortOrder }}">
        <div class="d-flex justify-content-between gap-2">
            <a href="{{ $type === 'trash' ? route('admin.cities.trash') : route('admin.cities') }}" class="btn btn-sm btn-danger">Reset</a>
            <button type="submit" class="btn btn-sm btn-primary">Apply</button>
        </div>
    </form>
</div>
