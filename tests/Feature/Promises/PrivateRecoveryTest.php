<?php

use App\Features\PromiseTracker\Actions\Data\CreatePromiseData;
use App\Features\PromiseTracker\Actions\Profiles\RemoveMember;
use App\Features\PromiseTracker\Actions\Records\CreatePromise;
use App\Features\PromiseTracker\Domain\Enums\Direction;
use App\Features\PromiseTracker\Domain\Enums\MemberRole;
use App\Features\PromiseTracker\Domain\Enums\RecordVisibility;
use App\Features\PromiseTracker\Models\Attachment;
use App\Features\PromiseTracker\Models\Party;
use App\Features\PromiseTracker\Models\PartyContact;
use App\Features\PromiseTracker\Models\ProfileMember;
use App\Features\PromiseTracker\Models\Reminder;
use App\Features\PromiseTracker\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

pest()->use(RefreshDatabase::class);

test('departed members can recover only their private data without regaining workspace access', function () {
    Storage::fake('private');
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();
    $profile = $owner->financialProfiles()->firstOrFail();
    $membership = ProfileMember::query()->forceCreate([
        'profile_id' => $profile->getKey(),
        'user_id' => $member->getKey(),
        'role' => MemberRole::Editor,
        'accepted_at' => now(),
    ]);
    $make = fn (User $creator, string $name, RecordVisibility $visibility, string $amount) => app(CreatePromise::class)->handle($creator, $profile, CreatePromiseData::fromInput([
        'partyName' => $name,
        'direction' => Direction::Payable->value,
        'amount' => $amount,
        'visibility' => $visibility->value,
    ], 'MYR'));
    $mine = $make($member, 'My private person', RecordVisibility::Private, '12.34');
    $make($owner, 'Owner private secret', RecordVisibility::Private, '500.00');
    $make($member, 'Shared workspace secret', RecordVisibility::Shared, '400.00');
    $party = Party::factory()->create([
        'profile_id' => $profile->getKey(),
        'private_owner_id' => $member->getKey(),
        'display_name' => 'Unlinked private contact',
    ]);
    PartyContact::factory()->create(['party_id' => $party->getKey(), 'value' => 'private-contact@example.test']);
    $reminder = Reminder::factory()->create([
        'obligation_id' => $mine->obligations()->firstOrFail()->getKey(),
        'created_by' => $member->getKey(),
    ]);
    $attachment = Attachment::factory()->create([
        'profile_id' => $profile->getKey(),
        'attachable_type' => $mine->getMorphClass(),
        'attachable_id' => $mine->getKey(),
        'recorded_by' => $member->getKey(),
        'original_name' => 'private.txt',
        'disk_path' => 'private-recovery/test.txt',
        'link_url' => null,
    ]);
    Storage::disk('private')->put($attachment->disk_path, 'private evidence');
    Attachment::factory()->create([
        'profile_id' => $profile->getKey(),
        'attachable_type' => $profile->getMorphClass(),
        'attachable_id' => $profile->getKey(),
        'recorded_by' => $owner->getKey(),
        'original_name' => 'workspace-secret.txt',
        'link_url' => 'https://example.test/shared-secret',
    ]);

    $url = route('private-recovery.download', $membership->getKey());
    $this->actingAs($member)->withSession(['auth.password_confirmed_at' => time()])->get($url)->assertNotFound();
    app(RemoveMember::class)->handle($owner, $membership);
    $this->actingAs($owner)->get($url)->assertNotFound();
    $this->actingAs($outsider)->get($url)->assertNotFound();
    $this->actingAs($member)->get(route('profile.exports.zip', $profile))->assertNotFound();
    $this->get(route('promises.show', [$profile, $mine]))->assertNotFound();
    $this->get(route('private-recovery.index'))->assertOk()->assertSee($url);

    $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/zip');
    expect($response->baseResponse)->toBeInstanceOf(BinaryFileResponse::class);
    $path = $response->baseResponse->getFile()->getPathname();
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    try {
        $json = $zip->getFromName('export.json');
        expect($json)->toBeString();
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        expect($data['restorable'])->toBeFalse()
            ->and($data['recovery_scope'])->toBe('departed_creator')
            ->and(array_column($data['records'], 'id'))->toBe([$mine->getKey()])
            ->and($data['totals']['to_pay'])->toBe(['MYR' => 1234])
            ->and($data['records'][0]['obligations'][0]['reminders'][0]['id'])->toBe($reminder->getKey())
            ->and($data['attachments'][0]['url'])->toBeNull()
            ->and($zip->getFromName('files/'.$attachment->getKey().'/private.txt'))->toBe('private evidence')
            ->and($json)->toContain('private-contact@example.test')
            ->not->toContain('Owner private secret')
            ->not->toContain('Shared workspace secret')
            ->not->toContain('workspace-secret.txt')
            ->not->toContain('member_removed');
    } finally {
        $zip->close();
        unlink($path);
    }

    $membership->forceFill(['revoked_at' => null])->save();
    $this->get($url)->assertNotFound();
});

test('private recovery requires fresh password confirmation', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('private-recovery.index'))->assertRedirect(route('password.confirm'));
});
