<?php

declare(strict_types=1);

namespace App\Features\PromiseTracker\Actions\Notifications;

use App\Features\PromiseTracker\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;

final readonly class MarkNotificationsRead
{
    public function one(DatabaseNotification $notification): void
    {
        $notification->markAsRead();
    }

    public function all(User $user): void
    {
        DB::table('notifications')
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);
    }
}
