<?php

declare(strict_types=1);

namespace App\Features\PromiseTracker\EntryPoints\Livewire\Parties;

use App\Features\PromiseTracker\Actions\Data\ResolveCounterpartyData;
use App\Features\PromiseTracker\Actions\Parties\ResolveCounterparty;
use App\Features\PromiseTracker\Domain\Enums\PartyKind;
use App\Features\PromiseTracker\Domain\Enums\PartyStatus;
use App\Features\PromiseTracker\Domain\Queries\NettingSuggestion;
use App\Features\PromiseTracker\Models\FinancialProfile;
use App\Features\PromiseTracker\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

final class Index extends Component
{
    use WithPagination;

    public FinancialProfile $profile;

    public string $name = '';

    public PartyKind $kind = PartyKind::Individual;

    #[Url]
    public string $statusFilter = PartyStatus::Active->value;

    public function mount(FinancialProfile $profile): void
    {
        $this->profile = $profile;
        Gate::authorize('manageParties', $this->profile);
    }

    public function save(ResolveCounterparty $resolveCounterparty): void
    {
        $resolveCounterparty->handle($this->profile, ResolveCounterpartyData::fromInput([
            'name' => $this->name,
            'kind' => $this->kind->value,
        ]));
        $this->reset('name');
        $this->resetPage();
        session()->flash('party-created', __('app.person_saved'));
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function render(NettingSuggestion $nettingSuggestion): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);
        $parties = $this->profile->parties()
            ->when($this->statusFilter === PartyStatus::Archived->value, fn (Builder $query): Builder => $query->where('status', PartyStatus::Archived->value))
            ->when($this->statusFilter === PartyStatus::Active->value, fn (Builder $query): Builder => $query->where('status', PartyStatus::Active->value))
            ->latest()
            ->latest('id')
            ->paginate(30);

        return view('livewire.parties.index', [
            'parties' => $parties,
            'nettingSuggestions' => $nettingSuggestion->forProfile($this->profile, $user),
        ])->layout('layouts.app', ['title' => __('app.people_title')]);
    }
}
