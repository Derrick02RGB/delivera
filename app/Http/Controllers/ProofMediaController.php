<?php

namespace App\Http\Controllers;

use App\Models\DeliveryProof;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProofMediaController extends Controller
{
    public function show(Request $request, DeliveryProof $proof): StreamedResponse
    {
        $user = $request->user();
        $proof->load('delivery.order.customer', 'delivery.driver');

        $allowed = in_array($user->role, [User::ROLE_ADMIN, User::ROLE_OPERATIONAL, User::ROLE_MANAGER], true)
            || ($user->role === User::ROLE_DRIVER && $proof->delivery?->driver?->user_id === $user->id)
            || ($user->role === User::ROLE_CUSTOMER && $proof->delivery?->order?->customer?->user_id === $user->id);

        if (! $allowed) {
            abort(403, 'Anda tidak berhak melihat bukti penerimaan ini.');
        }

        if (! Storage::disk('public')->exists($proof->photo)) {
            abort(404, 'File bukti penerimaan tidak ditemukan.');
        }

        $ext = strtolower(pathinfo($proof->photo, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/jpeg',
        };

        return Storage::disk('public')->response($proof->photo, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
