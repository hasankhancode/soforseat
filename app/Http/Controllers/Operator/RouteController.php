<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\StoreRouteRequest;
use App\Http\Requests\Operator\UpdateRouteRequest;
use App\Models\Location;
use App\Models\Route;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RouteController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Route::class);

        $routes = Route::query()
            ->with(['origin:id,name', 'destination:id,name'])
            ->where('operator_id', $request->user()->operator_id)
            ->latest()
            ->paginate(15, ['id', 'operator_id', 'origin_location_id', 'destination_location_id', 'distance_km', 'estimated_duration_minutes', 'is_active'])
            ->withQueryString();

        $locations = Location::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'division']);

        return Inertia::render('operator/Routes/Index', [
            'routes' => $routes,
            'locations' => $locations,
        ]);
    }

    public function store(StoreRouteRequest $request): RedirectResponse
    {
        Route::create([
            ...$request->validated(),
            'operator_id' => $request->user()->operator_id,
        ]);

        return back()->with('status', 'Route created.');
    }

    public function update(UpdateRouteRequest $request, Route $route): RedirectResponse
    {
        $route->update($request->validated());

        return back()->with('status', 'Route updated.');
    }

    public function destroy(Route $route): RedirectResponse
    {
        Gate::authorize('delete', $route);

        if ($route->trips()->exists()) {
            return back()->withErrors([
                'route' => 'Cannot delete a route that has scheduled trips.',
            ]);
        }

        $route->delete();

        return back()->with('status', 'Route deleted.');
    }
}
