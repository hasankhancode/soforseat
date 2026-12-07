<?php

namespace App\Http\Controllers\Operator;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\StoreStaffRequest;
use App\Http\Requests\Operator\UpdateStaffRequest;
use App\Models\Counter;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    public function index(Request $request): Response
    {
        $operatorId = $request->user()->operator_id;

        $staff = User::query()
            ->with('counter:id,name')
            ->where('operator_id', $operatorId)
            ->where('role', UserRole::COUNTER_MASTER)
            ->latest()
            ->get(['id', 'name', 'phone', 'email', 'counter_id', 'is_active']);

        $counters = Counter::query()
            ->where('operator_id', $operatorId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('operator/Staff/Index', [
            'staff' => $staff,
            'counters' => $counters,
        ]);
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $data = $request->validated();

        User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'password' => $data['password'],
            'role' => UserRole::COUNTER_MASTER,
            'operator_id' => $request->user()->operator_id,
            'counter_id' => $data['counter_id'],
            'is_active' => true,
        ]);

        return back()->with('status', 'Counter staff account created.');
    }

    public function update(UpdateStaffRequest $request, User $staff): RedirectResponse
    {
        $staff->update($request->validated());

        return back()->with('status', 'Counter staff updated.');
    }
}
