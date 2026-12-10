<?php

declare(strict_types=1);

namespace App\Features\PromiseTracker\Actions\Parties;

use App\Features\PromiseTracker\Models\FinancialProfile;
use App\Features\PromiseTracker\Models\Party;
use App\Features\PromiseTracker\Models\PartyPrivateNote;
use App\Features\PromiseTracker\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

final readonly class SavePartyPrivateNote
{
    public function handle(User $user, Party $party, string $note): void
    {
        $note = trim($note);
        Validator::make(['privateNote' => $note], ['privateNote' => ['nullable', 'string', 'max:4000']])->validate();
        Gate::forUser($user)->authorize('view', $party);

        DB::transaction(function () use ($user, $party, $note): void {
            $user = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $profile = FinancialProfile::query()->whereKey($party->profile_id)->lockForUpdate()->firstOrFail();
            $party = Party::query()->whereKey($party->getKey())->where('profile_id', $profile->getKey())->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('view', $party);
            $identity = ['party_id' => $party->getKey(), 'user_id' => $user->getKey()];

            if ($note === '') {
                PartyPrivateNote::query()->where($identity)->delete();

                return;
            }

            PartyPrivateNote::query()->updateOrCreate($identity, ['party_label' => $party->display_name, 'note' => $note]);
        });
    }
}
