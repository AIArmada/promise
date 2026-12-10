<div class="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6">
    @include('livewire.promises.detail.header')

    @if ($obligations->count() > 1)
        <section class="app-card rounded-2xl p-4" aria-label="{{ __('promises.select_part') }}">
            <flux:heading>{{ __('promises.select_part') }}</flux:heading>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($obligations as $part)
                    <button type="button" wire:key="select-part-{{ $part->id }}" wire:click="selectObligation('{{ $part->id }}')" wire:loading.attr="disabled" aria-pressed="{{ $part->id === $selectedObligationId ? 'true' : 'false' }}" class="rounded-lg border px-3 py-2 text-sm {{ $part->id === $selectedObligationId ? 'border-emerald-600 bg-emerald-50 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200' : 'border-zinc-300 dark:border-zinc-700' }}">
                        {{ $loop->iteration }}. {{ __('promises.subjects.'.$part->subject_type->value) }} · {{ __('promises.directions.'.$part->direction->value) }}
                    </button>
                @endforeach
            </div>
        </section>
    @endif

    @include('livewire.promises.detail.summary')

    @include('livewire.promises.detail.message')

    @include('livewire.promises.detail.notes-and-visibility')

    @include('livewire.promises.detail.sharing')

    @include('livewire.promises.detail.participants')

    @include('livewire.promises.detail.evidence')

    @include('livewire.promises.detail.terms-and-instalments')

    @include('livewire.promises.detail.obligations')

    @include('livewire.promises.detail.reminders')

    @include('livewire.promises.detail.history')

    @include('livewire.promises.detail.deletion')
</div>
