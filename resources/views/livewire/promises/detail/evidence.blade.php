<section id="evidence" x-data class="app-card rounded-2xl p-5 sm:p-7">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="lg">{{ __('promises.evidence') }}</flux:heading>
            <flux:text class="mt-1">{{ __('promises.evidence_description') }}</flux:text>
            <flux:text class="mt-2 text-sm text-emerald-700 dark:text-emerald-300">{{ $this->evidenceTargetDescription() }}</flux:text>
        </div>
        @can('update', $record)
            <flux:button wire:click="prepareRecordEvidence" variant="ghost" wire:loading.attr="disabled">{{ __('promises.add_evidence') }}</flux:button>
        @endcan
    </div>
    @if ($record->attachments->isNotEmpty())
        <div class="mt-5 space-y-2">
            @foreach ($record->attachments as $attachment)
                <div wire:key="record-attachment-{{ $attachment->id }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-zinc-50 px-3 py-2 text-sm dark:bg-zinc-900">
                    <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('attachments.download', now()->addMinutes(15), ['profile' => $profile, 'attachment' => $attachment]) }}" class="font-medium text-emerald-700 hover:underline">{{ $attachment->original_name }}</a>
                    @can('delete', $attachment)
                        <button type="button" wire:click="detachEvidence('{{ $attachment->id }}')" wire:confirm="{{ __('promises.remove_evidence_confirm') }}" wire:loading.attr="disabled" class="text-xs text-red-700 hover:underline">{{ __('app.remove') }}</button>
                    @endcan
                </div>
            @endforeach
        </div>
    @endif
    @can('update', $record)
        @if ($showEvidenceForm)
            <form wire:submit="saveEvidence" class="mt-5 grid gap-3 border-t border-zinc-200/80 pt-5 sm:grid-cols-3 dark:border-zinc-700/80">
                <input wire:model="evidenceFile" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.txt,.csv,.doc,.docx,.xls,.xlsx" class="block w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm sm:col-span-2" />
                <flux:select wire:model="evidenceCategory" :label="__('promises.category')">
                    @foreach (\App\Features\PromiseTracker\Domain\Enums\AttachmentCategory::cases() as $category)
                        <flux:select.option value="{{ $category->value }}">{{ __('promises.attachment_categories.'.$category->value) }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="evidenceLinkUrl" :label="__('promises.or_link_url')" placeholder="https://..." class="sm:col-span-2" />
                <div class="flex items-end"><flux:button type="submit" variant="primary" wire:loading.attr="disabled" class="w-full">{{ __('promises.save_evidence') }}</flux:button></div>
                @error('evidenceFile')<flux:text class="text-red-700 sm:col-span-3">{{ $message }}</flux:text>@enderror
                @error('linkUrl')<flux:text class="text-red-700 sm:col-span-3">{{ $message }}</flux:text>@enderror
                @error('evidence')<flux:text class="text-red-700 sm:col-span-3">{{ $message }}</flux:text>@enderror
            </form>
        @endif
    @endcan
</section>
