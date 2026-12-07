<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLocationRequest;
use App\Http\Requests\Admin\UpdateLocationRequest;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LocationController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Location::class);

        $search = trim((string) $request->query('search', ''));
        $division = trim((string) $request->query('division', ''));

        $locations = Location::query()
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($division !== '', fn ($q) => $q->where('division', $division))
            ->orderBy('name')
            ->paginate(15, ['id', 'name', 'slug', 'division', 'is_active'])
            ->withQueryString();

        $divisions = Location::query()
            ->whereNotNull('division')
            ->distinct()
            ->orderBy('division')
            ->pluck('division');

        return Inertia::render('admin/Locations/Index', [
            'locations' => $locations,
            'divisions' => $divisions,
            'filters' => [
                'search' => $search,
                'division' => $division,
            ],
        ]);
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        Location::create($request->validated());

        return back()->with('status', 'Location added successfully.');
    }

    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        $location->update($request->validated());

        return back()->with('status', 'Location updated successfully.');
    }

    public function destroy(Location $location): RedirectResponse
    {
        Gate::authorize('delete', $location);

        if ($location->counters()->exists() || $location->originRoutes()->exists() || $location->destinationRoutes()->exists()) {
            return back()->withErrors([
                'location' => 'Cannot delete a location that is linked to counters or routes.',
            ]);
        }

        $location->delete();

        return back()->with('status', 'Location deleted.');
    }
}
