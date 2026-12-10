<?php

declare(strict_types=1);

namespace App\Features\PromiseTracker\Actions\Parties;

use App\Features\PromiseTracker\Models\Party;
use App\Features\PromiseTracker\Models\PartyContact;
use App\Features\PromiseTracker\Models\User;
use App\Features\PromiseTracker\Persistence\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final readonly class SetPrimaryContact
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function handle(User $user, PartyContact $contact): PartyContact
    {
        $contact->loadMissing('party.profile');
        Gate::forUser($user)->authorize('manageContacts', $contact->party);

        return DB::transaction(function () use ($user, $contact): PartyContact {
            $party = Party::query()->whereKey($contact->party_id)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('manageContacts', $party);
            $locked = PartyContact::query()
                ->whereKey($contact->getKey())
                ->where('party_id', $party->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $party->contacts()->where('id', '<>', $locked->getKey())->update(['is_primary' => false]);
            $locked->forceFill(['is_primary' => true])->save();
            $party->loadMissing('profile');
            $this->activityLogger->record($party->profile, $user, $locked, 'party_contact_primary_set');

            return $locked->refresh();
        });
    }
}
