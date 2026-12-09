<?php

use App\Features\PromiseTracker\Actions\Data\CreatePromiseData;
use App\Features\PromiseTracker\Actions\Records\CreatePromise;
use App\Features\PromiseTracker\Domain\Enums\Direction;
use App\Features\PromiseTracker\Domain\Enums\RecordVisibility;
use App\Features\PromiseTracker\Domain\Enums\SubjectType;
use App\Features\PromiseTracker\Domain\Money\Money;
use App\Features\PromiseTracker\EntryPoints\Livewire\Promises\Create;
use App\Features\PromiseTracker\EntryPoints\Livewire\Today\Index;
use App\Features\PromiseTracker\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

pest()->use(RefreshDatabase::class);

test('today dashboard shows scoped attention items and masks balances until requested', function () {
    $user = User::factory()->create();
    $profile = $user->financialProfiles()->firstOrFail();
    $otherUser = User::factory()->create();
    $otherProfile = $otherUser->financialProfiles()->firstOrFail();

    app(CreatePromise::class)->handle($user, $profile, CreatePromiseData::fromInput([
        'partyName' => 'Visible overdue',
        'direction' => Direction::Payable->value,
        'amount' => '123.45',
        'dueOn' => today()->subDays(2)->toDateString(),
    ], 'MYR'));
    app(CreatePromise::class)->handle($otherUser, $otherProfile, CreatePromiseData::fromInput([
        'partyName' => 'Other profile hidden',
        'direction' => Direction::Payable->value,
        'amount' => '567.89',
        'dueOn' => today()->subDays(2)->toDateString(),
    ], 'MYR'));

    $this->actingAs($user)->get(route('today.index', $otherProfile))->assertNotFound();

    $component = Livewire::actingAs($user)->test(Index::class, ['profile' => $profile])
        ->assertSee(__('today.title'))
        ->assertSee('Visible overdue')
        ->assertDontSee('Other profile hidden')
        ->assertDontSee(Money::display(12345, 'MYR'));

    $component->set('showBalances', true)
        ->assertSee(Money::display(12345, 'MYR'))
        ->assertDontSee(Money::display(56789, 'MYR'))
        ->set('showBalances', false)
        ->assertDontSee(Money::display(12345, 'MYR'));
});

test('goal shortcuts select the subject and direction without putting private details in URLs', function () {
    $user = User::factory()->create();
    $profile = $user->financialProfiles()->firstOrFail();

    Livewire::withQueryParams(['direction' => 'receivable', 'subjectType' => 'quantity', 'partyName' => 'Ignored', 'note' => 'Ignored'])
        ->actingAs($user)
        ->test(Create::class, ['profile' => $profile])
        ->assertSet('direction', Direction::Receivable->value)
        ->assertSet('subjectType', SubjectType::Quantity)
        ->assertSet('visibility', RecordVisibility::Private)
        ->assertSet('partyName', '')
        ->assertSet('note', '');
});
