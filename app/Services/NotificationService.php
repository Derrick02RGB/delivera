<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    public function notifyUser(User|int $user, string $title, string $message, string $type = 'info', ?string $link = null): Notification
    {
        $userId = $user instanceof User ? $user->id : $user;

        return Notification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'link' => $link,
            'is_read' => false,
        ]);
    }

    public function notifyRoles(array|string $roles, string $title, string $message, string $type = 'info', ?string $link = null): void
    {
        $roles = (array) $roles;

        $users = User::query()
            ->whereIn('role', $roles)
            ->where('is_active', true)
            ->get(['id']);

        foreach ($users as $user) {
            $this->notifyUser($user->id, $title, $message, $type, $link);
        }
    }
}
