<?php

declare(strict_types=1);

namespace App\Features\PromiseTracker\Actions\Notifications;

use App\Features\PromiseTracker\Models\User;
use Illuminate\Notifications\DatabaseNotification;

final readonly class MarkNotificationsRead
{
    public function one(DatabaseNotification $notification): void
    {
        $notification->markAsRead();
    }

    public function all(User $user): void
    {
        $user->unreadNotifications()->update(['read_at' => now()]);
    }
}
