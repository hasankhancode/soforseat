<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\StoreCounterRequest;
use App\Http\Requests\Operator\UpdateCounterRequest;
use App\Models\Counter;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CounterController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Counter::class);

        $operatorId = $request->user()->operator_id;

        $counters = Counter::query()
            ->with('location:id,name,division')
            ->where('operator_id', $operatorId)
            ->orderBy('name')
            ->paginate(15, ['id', 'operator_id', 'location_id', 'name', 'address', 'phone', 'is_active'])
            ->withQueryString();

        $locations = Location::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'division']);

        return Inertia::render('operator/Counters/Index', [
            'counters' => $counters,
            'locations' => $locations,
        ]);
    }

    public function store(StoreCounterRequest $request): RedirectResponse
    {
        Counter::create([
            ...$request->validated(),
            'operator_id' => $request->user()->operator_id,
        ]);

        return back()->with('status', 'Counter added.');
    }

    public function update(UpdateCounterRequest $request, Counter $counter): RedirectResponse
    {
        $counter->update($request->validated());

        return back()->with('status', 'Counter updated.');
    }

    public function destroy(Counter $counter): RedirectResponse
    {
        Gate::authorize('delete', $counter);

        $counter->delete();

        return back()->with('status', 'Counter deleted.');
    }
}
