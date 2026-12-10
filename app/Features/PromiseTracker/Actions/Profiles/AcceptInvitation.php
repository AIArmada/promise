<?php

declare(strict_types=1);

namespace App\Features\PromiseTracker\Actions\Profiles;

use App\Features\PromiseTracker\Domain\Enums\MemberRole;
use App\Features\PromiseTracker\Domain\StringNormalizer;
use App\Features\PromiseTracker\Models\FinancialProfile;
use App\Features\PromiseTracker\Models\ProfileInvite;
use App\Features\PromiseTracker\Models\ProfileMember;
use App\Features\PromiseTracker\Models\User;
use App\Features\PromiseTracker\Persistence\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class AcceptInvitation
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function handle(User $user, string $token): ProfileMember
    {
        return DB::transaction(function () use ($user, $token): ProfileMember {
            $tokenHash = hash('sha256', $token);
            $profileId = ProfileInvite::query()->where('token_hash', $tokenHash)->value('profile_id');
            if (! is_string($profileId)) {
                throw ValidationException::withMessages(['invitation' => 'This invitation is no longer available.']);
            }

            $profile = FinancialProfile::query()->whereKey($profileId)->lockForUpdate()->firstOrFail();
            $invite = ProfileInvite::query()
                ->where('profile_id', $profileId)
                ->where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if ($invite === null || ! $invite->isUsable()) {
                throw ValidationException::withMessages(['invitation' => 'This invitation is no longer available.']);
            }

            if ($profile->owner_user_id === $user->getKey() || $invite->role === MemberRole::Owner) {
                throw ValidationException::withMessages(['invitation' => 'The profile owner cannot accept a membership invitation.']);
            }

            if (StringNormalizer::lowercase($user->email) !== StringNormalizer::lowercase($invite->email)) {
                throw ValidationException::withMessages(['invitation' => 'Sign in with the invited email address.']);
            }

            $member = ProfileMember::query()
                ->where('profile_id', $invite->profile_id)
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();
            if ($member !== null && $member->accepted_at !== null && $member->revoked_at === null) {
                throw ValidationException::withMessages(['invitation' => 'You are already an active member of this profile.']);
            }

            if ($member === null) {
                $member = new ProfileMember;
                $member->profile()->associate($invite->profile);
                $member->user()->associate($user);
            }
            $member->forceFill(['role' => $invite->role, 'accepted_at' => now(), 'revoked_at' => null])->save();
            $invite->forceFill(['accepted_at' => now()])->save();
            $this->activityLogger->record($invite->profile, $user, $member, 'member_invitation_accepted', after: [
                'role' => $member->role->value,
            ]);

            return $member->refresh();
        });
    }
}
