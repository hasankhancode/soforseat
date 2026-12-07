<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOperatorRequest;
use App\Http\Requests\Admin\UpdateOperatorRequest;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OperatorController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Operator::class);

        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $operators = Operator::query()
            ->withCount(['counters', 'buses'])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            }))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->get(['id', 'name', 'slug', 'trade_license', 'phone', 'email', 'commission_rate', 'status']);

        return Inertia::render('admin/Operators/Index', [
            'operators' => $operators,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function store(StoreOperatorRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $operator = Operator::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'trade_license' => $data['trade_license'] ?? null,
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'commission_rate' => $data['commission_rate'],
                'status' => $data['status'],
            ]);

            User::create([
                'name' => $data['admin_name'],
                'phone' => $data['admin_phone'],
                'email' => $data['admin_email'] ?? null,
                'password' => $data['admin_password'],
                'role' => UserRole::OPERATOR_ADMIN,
                'operator_id' => $operator->id,
                'is_active' => true,
            ]);
        });

        return back()->with('status', 'Operator and admin account created.');
    }

    public function update(UpdateOperatorRequest $request, Operator $operator): RedirectResponse
    {
        $operator->update($request->validated());

        return back()->with('status', 'Operator updated.');
    }

    public function approve(Operator $operator): RedirectResponse
    {
        Gate::authorize('update', $operator);

        $operator->update(['status' => 'approved']);

        return back()->with('status', 'Operator approved.');
    }

    public function suspend(Operator $operator): RedirectResponse
    {
        Gate::authorize('update', $operator);

        $operator->update(['status' => 'suspended']);

        return back()->with('status', 'Operator suspended.');
    }
}
