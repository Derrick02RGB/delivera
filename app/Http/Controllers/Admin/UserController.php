<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::with(['customer', 'driver.vehicle'])
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(15);

        $vehicles = Vehicle::orderBy('vehicle_number')->get();

        return view('admin.users.index', compact('users', 'vehicles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'phone' => ['nullable', 'string', 'max:30'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'license_number' => ['nullable', 'string', 'max:50'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'phone' => $validated['phone'] ?? null,
                'is_active' => true,
            ]);

            if ($user->role === User::ROLE_CUSTOMER) {
                Customer::create([
                    'user_id' => $user->id,
                    'company_name' => $validated['company_name'] ?: $user->name,
                    'address' => $validated['address'] ?: 'Alamat belum dilengkapi',
                    'phone' => $validated['phone'] ?: '-',
                ]);
            }

            if ($user->role === User::ROLE_DRIVER) {
                Driver::create([
                    'user_id' => $user->id,
                    'license_number' => $validated['license_number'] ?: 'SIM-B1-BARU',
                    'vehicle_id' => $validated['vehicle_id'] ?? null,
                    'status' => Driver::STATUS_AVAILABLE,
                ]);
            }
        });

        return back()->with('success', 'Akun pengguna baru berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        $user->load(['customer', 'driver']);
        $vehicles = Vehicle::orderBy('vehicle_number')->get();

        return view('admin.users.edit', compact('user', 'vehicles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:6'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'license_number' => ['nullable', 'string', 'max:50'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $user->is_active,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        if ($user->role === User::ROLE_DRIVER) {
            if ($user->driver) {
                $user->driver->update([
                    'license_number' => $validated['license_number'] ?? $user->driver->license_number,
                    'vehicle_id' => $request->has('vehicle_id') ? ($validated['vehicle_id'] ?? null) : $user->driver->vehicle_id,
                ]);
            } else {
                Driver::create([
                    'user_id' => $user->id,
                    'license_number' => $validated['license_number'] ?? 'SIM-B1-BARU',
                    'vehicle_id' => $validated['vehicle_id'] ?? null,
                    'status' => Driver::STATUS_AVAILABLE,
                ]);
            }
        }

        if ($user->role === User::ROLE_CUSTOMER) {
            if ($user->customer) {
                $user->customer->update([
                    'company_name' => $validated['company_name'] ?? $user->customer->company_name,
                    'address' => $validated['address'] ?? $user->customer->address,
                    'phone' => $validated['phone'] ?? $user->customer->phone,
                ]);
            } else {
                Customer::create([
                    'user_id' => $user->id,
                    'company_name' => $validated['company_name'] ?? $user->name,
                    'address' => $validated['address'] ?? 'Alamat belum dilengkapi',
                    'phone' => $user->phone ?: '-',
                ]);
            }
        }

        return redirect()->route('admin.users.index')
            ->with('success', "Akun {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        $user->delete();

        return back()->with('success', 'Akun pengguna berhasil dihapus.');
    }
}
