<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load(['customer', 'driver.vehicle']);

        return view('shared.profile', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ];

        if ($user->role === User::ROLE_CUSTOMER) {
            $rules['company_name'] = ['required', 'string', 'max:150'];
            $rules['address'] = ['required', 'string', 'max:500'];
        }

        if ($user->role === User::ROLE_DRIVER) {
            $rules['license_number'] = ['required', 'string', 'max:50'];
        }

        $validated = $request->validate($rules);

        $userData = [
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? $user->phone,
        ];

        if (! empty($validated['password'])) {
            $userData['password'] = Hash::make($validated['password']);
        }

        $user->update($userData);

        if ($user->role === User::ROLE_CUSTOMER && $user->customer) {
            $user->customer->update([
                'company_name' => $validated['company_name'],
                'address' => $validated['address'],
                'phone' => $validated['phone'] ?? $user->customer->phone,
            ]);
        }

        if ($user->role === User::ROLE_DRIVER && $user->driver) {
            $user->driver->update([
                'license_number' => $validated['license_number'],
            ]);
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
