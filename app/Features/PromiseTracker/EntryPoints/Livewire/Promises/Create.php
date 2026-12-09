<?php

namespace App\Features\PromiseTracker\EntryPoints\Livewire\Promises;

use App\Features\PromiseTracker\Actions\Data\CreatePromiseData;
use App\Features\PromiseTracker\Actions\Records\CreatePromise as CreatePromiseAction;
use App\Features\PromiseTracker\Domain\Enums\Direction;
use App\Features\PromiseTracker\Domain\Enums\PartyStatus;
use App\Features\PromiseTracker\Domain\Enums\RecordVisibility;
use App\Features\PromiseTracker\Domain\Enums\SubjectType;
use App\Features\PromiseTracker\Domain\Money\Currency;
use App\Features\PromiseTracker\Domain\Queries\PartySearch;
use App\Features\PromiseTracker\Models\FinancialProfile;
use App\Features\PromiseTracker\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

final class Create extends Component
{
    public FinancialProfile $profile;

    public string $partyName = '';

    public string $purpose = '';

    public ?string $partyId = null;

    public string $direction = Direction::Payable->value;

    public SubjectType $subjectType = SubjectType::Money;

    public string $amount = '';

    public string $currency = '';

    public ?string $dueOn = null;

    public string $note = '';

    public RecordVisibility $visibility = RecordVisibility::Private;

    public string $quantityName = '';

    public string $quantityTotal = '';

    public string $quantityUnit = '';

    public bool $isFractionable = false;

    public string $doneCriteria = '';

    public function mount(FinancialProfile $profile): void
    {
        $this->profile = $profile;
        Gate::authorize('createObligation', $profile);

        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        /** @var array<string, string> $prefill */
        $prefill = session()->pull('promise-prefill.'.$user->getKey().'.'.$profile->getKey(), []);
        $this->partyName = $prefill['partyName'] ?? '';
        $this->partyId = $prefill['partyId'] ?? null;
        $this->purpose = $prefill['purpose'] ?? '';
        $direction = $prefill['direction'] ?? request()->query('direction');
        $this->direction = (is_string($direction) ? Direction::tryFrom($direction) : null)->value ?? $this->direction;
        $subject = $prefill['subjectType'] ?? request()->query('subjectType');
        $this->subjectType = (is_string($subject) ? SubjectType::tryFrom($subject) : null) ?? $this->subjectType;
        $this->amount = $prefill['amount'] ?? '';
        $requestedCurrency = $prefill['currency'] ?? (string) $profile->base_currency;
        $this->currency = Currency::isSupported($requestedCurrency) ? $requestedCurrency : (string) $profile->base_currency;
        $this->dueOn = filled($prefill['dueOn'] ?? null) ? $prefill['dueOn'] : null;
        $this->note = $prefill['note'] ?? '';
        $visibility = $prefill['visibility'] ?? request()->query('visibility');
        $this->visibility = (is_string($visibility) ? RecordVisibility::tryFrom($visibility) : null) ?? $this->visibility;
        $this->quantityName = $prefill['quantityName'] ?? '';
        $this->quantityTotal = $prefill['quantityTotal'] ?? '';
        $this->quantityUnit = $prefill['quantityUnit'] ?? '';
        $this->isFractionable = ($prefill['isFractionable'] ?? '') === '1';
        $this->doneCriteria = $prefill['doneCriteria'] ?? '';
    }

    public function updatedPartyName(): void
    {
        $this->partyId = null;
    }

    public function updatedVisibility(): void
    {
        $this->partyId = null;
    }

    public function selectParty(string $partyId): void
    {
        Gate::authorize('createObligation', $this->profile);

        $user = Auth::user();
        abort_unless($user instanceof User, 401);
        $party = $this->profile->parties()->inNamespace($this->visibility->partyOwnerId($user->getKey()))
            ->whereKey($partyId)
            ->where('status', PartyStatus::Active->value)
            ->firstOrFail();

        $this->partyName = $party->display_name;
        $this->partyId = $party->getKey();
    }

    public function selectDirection(string $direction): void
    {
        $this->direction = Direction::fromRequest($direction)->value;
    }

    public function selectSubjectType(string $subjectType): void
    {
        $this->subjectType = SubjectType::from($subjectType);
    }

    public function save(CreatePromiseAction $createPromise): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        $data = CreatePromiseData::fromInput([
            'partyName' => $this->partyName,
            'purpose' => $this->purpose,
            'partyId' => $this->partyId,
            'direction' => $this->direction,
            'subjectType' => $this->subjectType->value,
            'amount' => $this->amount,
            'dueOn' => $this->dueOn,
            'note' => $this->note,
            'visibility' => $this->visibility->value,
            'quantityName' => $this->quantityName,
            'quantityTotal' => $this->quantityTotal,
            'quantityUnit' => $this->quantityUnit,
            'isFractionable' => $this->isFractionable,
            'doneCriteria' => $this->doneCriteria,
        ], $this->currency);

        $record = $createPromise->handle($user, $this->profile, $data);

        session()->flash('promise-created', 'Promise added.');
        $this->redirectRoute('promises.show', ['profile' => $this->profile, 'record' => $record], navigate: true);
    }

    public function render(PartySearch $partySearch): View
    {
        Gate::authorize('createObligation', $this->profile);

        $user = Auth::user();
        abort_unless($user instanceof User, 401);
        $partyMatches = $this->partyId === null
            ? $partySearch->forProfile($this->profile, $this->partyName, $this->visibility->partyOwnerId($user->getKey()))
            : new Collection;

        return view('livewire.promises.create', compact('partyMatches'))
            ->layout('layouts.app', ['title' => __('promises.create_title')]);
    }
}
