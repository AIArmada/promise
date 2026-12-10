<?php

use App\Features\PromiseTracker\Actions\Data\AddObligationData;
use App\Features\PromiseTracker\Actions\Data\CreatePromiseData;
use App\Features\PromiseTracker\Actions\Obligations\AddObligation;
use App\Features\PromiseTracker\Actions\Records\CreatePromise;
use App\Features\PromiseTracker\Domain\Enums\Direction;
use App\Features\PromiseTracker\Domain\Enums\MoneyEntry;
use App\Features\PromiseTracker\EntryPoints\Livewire\Promises\Show;
use App\Features\PromiseTracker\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

pest()->use(RefreshDatabase::class);

test('promise part selection scopes settlement and rejects another record obligation', function () {
    $user = User::factory()->create();
    $profile = $user->financialProfiles()->firstOrFail();
    $make = fn (string $name) => app(CreatePromise::class)->handle($user, $profile, CreatePromiseData::fromInput([
        'partyName' => $name,
        'direction' => Direction::Payable->value,
        'amount' => '100.00',
    ], 'MYR'));
    $record = $make('Multiple parts');
    $first = $record->obligations()->firstOrFail();
    $second = app(AddObligation::class)->handle($user, $record, AddObligationData::fromInput([
        'direction' => Direction::Receivable->value,
        'amount' => '50.00',
    ], 'MYR'));
    $outside = $make('Another record')->obligations()->firstOrFail();

    $component = Livewire::actingAs($user)->test(Show::class, ['profile' => $profile, 'record' => $record])
        ->assertSet('selectedObligationId', $first->getKey())
        ->set('partialAmount', '20.00')
        ->call('selectObligation', $second->getKey())
        ->assertSet('selectedObligationId', $second->getKey())
        ->assertSet('partialAmount', '')
        ->set('partialAmount', '10.00')
        ->call('recordPartial')
        ->assertHasNoErrors();

    expect($first->moneyMovements()->count())->toBe(1)
        ->and($second->moneyMovements()->where('entry', MoneyEntry::Collection->value)->count())->toBe(1);

    $component->call('selectObligation', $outside->getKey())->assertNotFound();
});
