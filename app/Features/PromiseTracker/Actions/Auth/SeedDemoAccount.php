<?php

declare(strict_types=1);

namespace App\Features\PromiseTracker\Actions\Auth;

use App\Features\PromiseTracker\Domain\Enums\MemberRole;
use App\Features\PromiseTracker\Models\FinancialProfile;
use App\Features\PromiseTracker\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final readonly class SeedDemoAccount
{
    /** @return array{User, FinancialProfile} */
    public function handle(): array
    {
        return DB::transaction(function (): array {
            $user = User::query()->firstOrCreate(
                ['email' => 'test@example.com'],
                ['name' => 'Test User', 'password' => Hash::make('password'), 'email_verified_at' => now()],
            );
            $user->forceFill(['name' => 'Test User', 'password' => Hash::make('password'), 'email_verified_at' => now()])->save();

            $profile = $user->financialProfiles()->firstOrCreate([
                'name' => 'Personal',
            ], [
                'base_currency' => 'MYR',
                'timezone' => 'Asia/Kuala_Lumpur',
            ]);
            $profile->members()->firstOrCreate([
                'user_id' => $user->getKey(),
            ], [
                'role' => MemberRole::Owner,
                'accepted_at' => now(),
            ]);

            return [$user, $profile];
        });
    }
}
