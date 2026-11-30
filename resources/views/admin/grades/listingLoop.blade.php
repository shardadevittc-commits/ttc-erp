
@forelse($listing->items() as $k => $row)
<tr>
    <td>
        {{ $row->id }}
    </td>

    <td>
        <div class="d-flex justify-content-start align-items-center user-name">
            <div class="d-flex flex-column">
                <a href="{{ route('grades.view', ['id' => $row->id]) }}"
                   class="text-body text-truncate">
                    <span class="fw-medium">
                        {{ $row->grade_name ?: 'Unnamed Grade' }}
                    </span>
                </a>
            </div>
        </div>
    </td>

    <td>
        @if($row->gradetype == 1)
            <span class="badge bg-success">Modified</span>
        @else
            <span class="badge bg-secondary">Standard</span>
        @endif
    </td>

    <td>
        {{ $row->gradedesc ?: '-' }}
    </td>

    <td>
        {{ $row->createdon ? \Carbon\Carbon::parse($row->createdon)->format('d M, Y') : '-' }}
    </td>

    <td>
        <div class="d-flex align-items-center">

            <a class="dropdown-item"
               href="{{ route('grades.add_with_specs', ['back_url' => url()->full(), 'id' => $row->id]) }}"
               title="Edit">
                <i class="fas fa-edit text-primary"></i>
            </a>

            <a class="dropdown-item"
               href="{{ route('grades.view', ['id' => $row->id]) }}"
               title="View">
                <i class="fas fa-eye text-info"></i>
            </a>

            <form action="{{ route('grades.delete', $row->id) }}"
                method="POST"
                class="d-inline"
                onsubmit="return confirm('Are you sure you want to delete this grade?');">

                @csrf
                @method('DELETE')

                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="fa fa-trash"></i>
                </button>

            </form>

        </div>
    </td>
</tr>

@empty
<tr>
    <td colspan="6" class="text-center py-3">
        No records found!
    </td>
</tr>
@endforelse
