@forelse($listing->items() as $row)
    <tr>
        <td>
            <div class="form-check">
                <input type="checkbox" class="form-check-input listing_check" value="{{ $row->id }}" id="listing_check{{ $row->id }}">
                <label class="form-check-label" for="listing_check{{ $row->id }}"></label>
            </div>
        </td>
        <td>{{ $row->id }}</td>
        <td>{{ $row->state?->country?->name ?? '-' }}</td>
        <td>{{ $row->state?->name ?? '-' }}</td>
        <td>{{ $row->name }}</td>
        <td>
            @if($type === 'trash')
                <span class="badge {{ $row->status ? 'bg-success' : 'bg-secondary' }}">{{ $row->status ? 'Active' : 'Inactive' }}</span>
            @else
                <div class="form-check form-switch mt-2">
                    @php($switchUrl = route('admin.actions.switchUpdate', ['relation' => 'cities', 'field' => 'status', 'id' => $row->id]))
                    <input type="checkbox" name="status" class="form-check-input" value="1" onchange="switch_action('{{ $switchUrl }}', this)" @checked($row->status)>
                </div>
            @endif
        </td>
        <td>{{ $row->created_at ? _dt($row->created_at) : '-' }}</td>
        <td class="text-right">
            <div class="action_dropdown btn-group">
                <button type="button" class="btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="City actions">
                    <i class="fas fa-ellipsis-v"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @if($type === 'trash')
                        @if(Permission::hasPermission('cities', 'update'))
                            <li>
                                <form action="{{ route('admin.cities.restore', ['id' => $row->id]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="dropdown-item"><i class="fas fa-trash-restore text-info"></i> Restore</button>
                                </form>
                            </li>
                        @endif
                        @if(Permission::hasPermission('cities', 'delete'))
                            <li>
                                <form action="{{ route('admin.cities.trashDelete', ['id' => $row->id]) }}" method="POST" onsubmit="return confirm('Permanently delete this city?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dropdown-item text-danger"><i class="fas fa-trash-alt"></i> Delete permanently</button>
                                </form>
                            </li>
                        @endif
                    @else
                        @if(Permission::hasPermission('cities', 'update'))
                            <li><a class="dropdown-item" href="{{ route('admin.cities.edit', ['id' => $row->id]) }}"><i class="fas fa-edit text-primary"></i> Edit</a></li>
                        @endif
                        @if(Permission::hasPermission('cities', 'listing'))
                            <li><a class="dropdown-item" href="{{ route('admin.cities.view', ['id' => $row->id]) }}"><i class="fas fa-eye text-info"></i> View</a></li>
                        @endif
                        @if(Permission::hasPermission('cities', 'delete'))
                            <li>
                                <form action="{{ route('admin.cities.delete', ['id' => $row->id]) }}" method="POST" onsubmit="return confirm('Move this city to trash?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dropdown-item text-danger"><i class="fas fa-trash-alt"></i> Move to trash</button>
                                </form>
                            </li>
                        @endif
                    @endif
                </ul>
            </div>
        </td>
    </tr>
@empty
    <tr><td colspan="8" class="text-center py-4">No cities found.</td></tr>
@endforelse
