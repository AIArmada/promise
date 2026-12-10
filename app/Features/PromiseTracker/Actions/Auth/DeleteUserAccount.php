<?php

declare(strict_types=1);

namespace App\Features\PromiseTracker\Actions\Auth;

use AIArmada\CommerceSupport\Features\UserPreferences\Actions\DeleteNotificationPreference;
use AIArmada\CommerceSupport\Features\UserPreferences\Models\NotificationPreference;
use App\Features\PromiseTracker\Domain\Enums\RecordVisibility;
use App\Features\PromiseTracker\Models\FinancialProfile;
use App\Features\PromiseTracker\Models\Party;
use App\Features\PromiseTracker\Models\Record;
use App\Features\PromiseTracker\Models\RecordShare;
use App\Features\PromiseTracker\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final readonly class DeleteUserAccount
{
    public function __construct(private DeleteNotificationPreference $deletePreference) {}

    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $locked = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            $this->ensureWorkspaceDataIsSafeToDelete($locked);

            foreach (NotificationPreference::query()->whereMorphedTo('user', $locked)->get() as $preference) {
                if (! $this->deletePreference->execute($locked, $preference->id)) {
                    throw new RuntimeException('Unable to delete notification preference.');
                }
            }

            if (! $locked->delete()) {
                throw new RuntimeException('Unable to delete account.');
            }
        });
    }

    private function ensureWorkspaceDataIsSafeToDelete(User $user): void
    {
        $userId = $user->getKey();
        $ownedProfiles = FinancialProfile::query()
            ->where('owner_user_id', $userId)
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id');

        $ownedWorkspaceRecords = Record::query()->whereIn('profile_id', $ownedProfiles)
            ->where(fn (Builder $records): Builder => $records
                ->where('visibility', RecordVisibility::Shared->value)
                ->orWhereNull('created_by')
                ->orWhere('created_by', '!=', $userId))
            ->exists();
        $otherPrivateRecords = Record::query()->where('created_by', $userId)
            ->where('visibility', RecordVisibility::Private->value)
            ->whereNotIn('profile_id', $ownedProfiles)
            ->exists();
        $otherPrivatePeople = Party::query()->where('private_owner_id', $userId)
            ->whereNotIn('profile_id', $ownedProfiles)
            ->exists();
        $ownedOtherPrivatePeople = Party::query()->whereIn('profile_id', $ownedProfiles)
            ->whereNotNull('private_owner_id')
            ->where('private_owner_id', '!=', $userId)
            ->exists();
        $otherMembers = FinancialProfile::query()->whereIn('id', $ownedProfiles)
            ->whereHas('members', fn (Builder $members): Builder => $members
                ->where('user_id', '!=', $userId)
                ->whereNotNull('accepted_at')
                ->whereNull('revoked_at'))
            ->exists();
        $issuedShares = RecordShare::query()->where('created_by', $userId)->exists();

        if ($ownedWorkspaceRecords || $otherPrivateRecords || $otherPrivatePeople
            || $ownedOtherPrivatePeople || $otherMembers || $issuedShares) {
            throw ValidationException::withMessages(['account' => __('app.account_deletion_workspace_review')]);
        }
    }
}
