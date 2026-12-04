<form method="GET" action="{{ route('dashboard') }}" class="row g-2 align-items-end mt-2">
    @foreach ($universalFilter as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach

    @foreach ($personalFilterKeys as $otherKey)
        @if ($otherKey !== $sectionKey && $personalFilters[$otherKey]['from'])
            <input type="hidden" name="{{ $otherKey }}_from" value="{{ $personalFilters[$otherKey]['from'] }}">
            <input type="hidden" name="{{ $otherKey }}_to" value="{{ $personalFilters[$otherKey]['to'] }}">
        @endif
    @endforeach

    <div class="col-6 col-md-auto">
        <label class="form-label small mb-1" for="{{ $sectionKey }}-from">From</label>
        <input id="{{ $sectionKey }}-from" type="date" name="{{ $sectionKey }}_from"
            class="form-control form-control-sm" value="{{ $personalFilters[$sectionKey]['from'] }}">
    </div>
    <div class="col-6 col-md-auto">
        <label class="form-label small mb-1" for="{{ $sectionKey }}-to">To</label>
        <input id="{{ $sectionKey }}-to" type="date" name="{{ $sectionKey }}_to"
            class="form-control form-control-sm" value="{{ $personalFilters[$sectionKey]['to'] }}">
    </div>
    <div class="col-12 col-md-auto d-flex gap-2">
        <button type="submit" class="btn btn-primary btn-sm">
            Apply
            <span class="spinner-border spinner-border-sm ms-1 d-none" role="status" aria-hidden="true"></span>
        </button>
        <button type="submit" name="reset_filter" value="{{ $sectionKey }}" class="btn btn-outline-secondary btn-sm">
            Reset
            <span class="spinner-border spinner-border-sm ms-1 d-none" role="status" aria-hidden="true"></span>
        </button>
    </div>
</form>
