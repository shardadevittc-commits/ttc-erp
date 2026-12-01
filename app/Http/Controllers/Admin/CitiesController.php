<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\State;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CitiesController extends Controller
{
    public function index(Request $request, ?string $type = null)
    {
        $type = $type === 'trash' ? 'trash' : null;
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['0', '1'])],
            'created_on' => ['sometimes', 'array'],
            'created_on.0' => ['nullable', 'date_format:Y-m-d'],
            'created_on.1' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $query = City::query()->with('state.country');

        if ($type === 'trash') {
            $query->onlyTrashed();
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('cities.name', 'like', "%{$search}%")
                    ->orWhere('cities.id', 'like', "%{$search}%")
                    ->orWhereHas('state', fn ($state) => $state->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('state.country', fn ($country) => $country->where('name', 'like', "%{$search}%"));
            });
        }

        if (isset($filters['status']) && $filters['status'] !== null) {
            $query->where('cities.status', (int) $filters['status']);
        }

        $createdOn = $filters['created_on'] ?? [];
        if (!empty($createdOn[0])) {
            $query->whereDate('cities.created_at', '>=', $createdOn[0]);
        }
        if (!empty($createdOn[1])) {
            $query->whereDate('cities.created_at', '<=', $createdOn[1]);
        }

        $sortBy = $request->query('sort_by', 'id');
        $allowedSortColumns = ['id', 'name', 'state.name', 'country.name', 'status', 'created_at'];
        if (!in_array($sortBy, $allowedSortColumns, true)) {
            $sortBy = 'id';
        }

        $sortOrder = $request->query('sort_order') === 'asc' ? 'asc' : 'desc';
        if ($sortBy === 'state.name') {
            $query->orderBy(
                State::query()->select('name')->whereColumn('states.id', 'cities.state_id'),
                $sortOrder
            );
        } elseif ($sortBy === 'country.name') {
            $query->orderBy(
                Country::query()
                    ->select('countries.name')
                    ->join('states', 'states.country_id', '=', 'countries.id')
                    ->whereColumn('states.id', 'cities.state_id'),
                $sortOrder
            );
        } else {
            $query->orderBy('cities.' . $sortBy, $sortOrder);
        }

        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
        $listing = $query->paginate($perPage)->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'status' => true,
                'html' => view('admin.cities.listingLoop', compact('listing', 'type'))->render(),
                'pagination' => $listing->links('pagination::bootstrap-5')->toHtml(),
            ]);
        }

        return view('admin.cities.index', $this->viewData([
            'listing' => $listing,
            'type' => $type,
            'trashCount' => City::onlyTrashed()->count(),
            'search' => $search,
            'sortBy' => $sortBy,
            'sortOrder' => $sortOrder,
        ]));
    }

    public function add(Request $request)
    {
        if ($request->isMethod('post')) {
            City::create($request->validate($this->validationRules($request)));

            return redirect()->route('admin.cities')->with('success', 'City added successfully.');
        }

        return view('admin.cities.add', $this->formViewData());
    }

    public function view(int $id)
    {
        return view('admin.cities.view', $this->viewData([
            'cities' => City::with('state.country')->findOrFail($id),
        ]));
    }

    public function edit(Request $request, int $id)
    {
        $city = City::findOrFail($id);

        if ($request->isMethod('post')) {
            $city->update($request->validate($this->validationRules($request, $city)));

            return redirect()->route('admin.cities')->with('success', 'City updated successfully.');
        }

        return view('admin.cities.edit', $this->formViewData($city));
    }

    public function destroy(int $id)
    {
        City::findOrFail($id)->delete();

        return redirect()->route('admin.cities')->with('success', 'City moved to trash.');
    }

    public function trash(Request $request)
    {
        return $this->index($request, 'trash');
    }

    public function restore(int $id)
    {
        City::onlyTrashed()->findOrFail($id)->restore();

        $route = City::onlyTrashed()->exists() ? 'admin.cities.trash' : 'admin.cities';

        return redirect()->route($route)->with('success', 'City restored successfully.');
    }

    public function trashDelete(int $id)
    {
        City::onlyTrashed()->findOrFail($id)->forceDelete();

        $route = City::onlyTrashed()->exists() ? 'admin.cities.trash' : 'admin.cities';

        return redirect()->route($route)->with('success', 'City permanently deleted.');
    }

    public function emptyTrash()
    {
        City::onlyTrashed()->forceDelete();

        return redirect()->route('admin.cities')->with('success', 'Trash emptied successfully.');
    }

    public function bulkActions(Request $request, string $action)
    {
        $allowedActions = ['active', 'inactive', 'delete', 'restore', 'trash_delete'];
        abort_unless(in_array($action, $allowedActions, true), 404);

        $ids = $request->input('ids');
        if (!is_array($ids) || $ids === []) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please select at least one record.',
            ], 422);
        }

        foreach ($ids as $id) {
            if (!is_numeric($id) || (int) $id < 1) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'The selected records are invalid.',
                ], 422);
            }
        }
        $ids = array_values(array_unique(array_map('intval', $ids)));

        $query = in_array($action, ['restore', 'trash_delete'], true)
            ? City::onlyTrashed()->whereKey($ids)
            : City::whereKey($ids);

        switch ($action) {
            case 'active':
                $count = $query->update(['status' => true]);
                $message = "{$count} cities published.";
                break;
            case 'inactive':
                $count = $query->update(['status' => false]);
                $message = "{$count} cities unpublished.";
                break;
            case 'delete':
                $count = $query->delete();
                $message = "{$count} cities moved to trash.";
                break;
            case 'restore':
                $count = $query->restore();
                $message = "{$count} cities restored.";
                break;
            default:
                $count = $query->forceDelete();
                $message = "{$count} cities permanently deleted.";
                break;
        }

        $trashCount = City::onlyTrashed()->count();

        return response()->json([
            'status' => 'success',
            'redirect_url' => $trashCount === 0 && in_array($action, ['restore', 'trash_delete'], true)
                ? route('admin.cities')
                : '',
            'message' => $message,
        ]);
    }

    private function validationRules(Request $request, ?City $city = null): array
    {
        $uniqueName = Rule::unique('cities', 'name')
            ->where('state_id', $request->input('state_id'));

        if ($city !== null) {
            $uniqueName->ignore($city->id);
        }

        return [
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'name' => ['required', 'string', 'max:150', $uniqueName],
            'status' => ['required', 'boolean'],
        ];
    }

    private function formViewData(?City $city = null): array
    {
        $states = State::query()->with('country')->where('status', true);
        if ($city !== null) {
            $states->orWhere('id', $city->state_id);
        }

        return $this->viewData([
            'city' => $city,
            'states' => $states->orderBy('name')->get(),
        ]);
    }

    private function viewData(array $data = []): array
    {
        return array_merge([
            'title' => 'City',
            'pluralTitle' => 'Cities',
            'routePrefix' => 'admin.cities',
        ], $data);
    }
}
