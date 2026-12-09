<?php

use App\Features\PromiseTracker\Domain\Queries\RecordVisibilityQuery;
use App\Features\PromiseTracker\Models\Record;
use App\Features\PromiseTracker\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('record ID filtering fails closed for empty or malformed UUID lists', function () {
    $user = User::factory()->create();
    $record = Record::factory()->create(['profile_id' => $user->financialProfiles()->firstOrFail()->getKey()]);
    $other = User::factory()->create();
    $hidden = Record::factory()->create(['profile_id' => $other->financialProfiles()->firstOrFail()->getKey()]);
    $query = app(RecordVisibilityQuery::class);
    $visible = $query->forUser(Record::query(), $user);

    expect($query->withinIds(clone $visible, [])->pluck('id')->all())->toBe([])
        ->and($query->withinIds(clone $visible, ['not-a-uuid'])->pluck('id')->all())->toBe([])
        ->and($query->withinIds(clone $visible, [$record->getKey(), 'not-a-uuid'])->pluck('id')->all())->toBe([])
        ->and($query->withinIds(clone $visible, [$record->getKey(), $hidden->getKey()])->pluck('id')->all())->toBe([$record->getKey()]);
});
