<x-layouts::app :title="__('app.private_recovery_title')">
    <section class="mx-auto max-w-3xl space-y-6">
        <flux:heading size="xl">{{ __('app.private_recovery_title') }}</flux:heading>
        <flux:text>{{ __('app.private_recovery_intro') }}</flux:text>
        <flux:text>{{ __('app.private_recovery_warning') }}</flux:text>

        @forelse ($memberships as $membership)
            <div class="app-card flex flex-wrap items-center justify-between gap-4 rounded-2xl p-5">
                <flux:text>{{ __('app.private_recovery_departed', ['date' => $membership->revoked_at->toDateString()]) }}</flux:text>
                <flux:button :href="route('private-recovery.download', $membership->getKey())">{{ __('app.private_recovery_download') }}</flux:button>
            </div>
        @empty
            <flux:text>{{ __('app.private_recovery_empty') }}</flux:text>
        @endforelse

        <flux:link :href="route('profile.edit')">{{ __('app.private_recovery_back') }}</flux:link>
    </section>
</x-layouts::app>
