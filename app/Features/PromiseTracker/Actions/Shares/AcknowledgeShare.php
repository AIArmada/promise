<?php

namespace App\Features\PromiseTracker\Actions\Shares;

use App\Features\PromiseTracker\Actions\Data\AcknowledgeShareData;
use App\Features\PromiseTracker\Domain\Enums\NotificationType;
use App\Features\PromiseTracker\Domain\Queries\AgreementSnapshot;
use App\Features\PromiseTracker\Domain\Queries\ChargeTermsHash;
use App\Features\PromiseTracker\Models\Obligation;
use App\Features\PromiseTracker\Models\ObligationChargeTerm;
use App\Features\PromiseTracker\Models\Record;
use App\Features\PromiseTracker\Models\RecordShare;
use App\Features\PromiseTracker\Notifications\ShareAccepted as ShareAcceptedNotification;
use App\Features\PromiseTracker\Persistence\ActivityLogger;
use App\Features\PromiseTracker\Persistence\GenerateCharges;
use App\Features\PromiseTracker\Services\RecordShareNotificationRecipients;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

final class AcknowledgeShare
{
    public function __construct(
        private readonly AgreementSnapshot $agreementSnapshot,
        private readonly ChargeTermsHash $chargeTermsHash,
        private readonly ActivityLogger $activityLogger,
        private readonly RecordShareNotificationRecipients $recipients,
        private readonly GenerateCharges $generateCharges,
    ) {}

    public function handle(RecordShare $share, AcknowledgeShareData $data): RecordShare
    {
        return DB::transaction(function () use ($share, $data): RecordShare {
            $lockedShare = RecordShare::query()->active()->whereKey($share->getKey())->lockForUpdate()->firstOrFail();
            $record = Record::query()->whereKey($lockedShare->record_id)->lockForUpdate()->firstOrFail();
            $record->loadMissing('profile');
            $obligations = Obligation::query()
                ->where('record_id', $record->getKey())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $terms = ObligationChargeTerm::query()
                ->whereIn('obligation_id', $obligations->modelKeys())
                ->orderBy('obligation_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('obligation_id');
            $obligations->load('moneySubject');
            $expectedHashes = [];

            foreach ($obligations as $obligation) {
                if ($obligation->moneySubject !== null && $terms->has($obligation->getKey())) {
                    $obligation->setRelation('chargeTerms', $terms->get($obligation->getKey()));
                    $expectedHashes[$obligation->getKey()] = $this->chargeTermsHash->forObligation($obligation);
                }
            }

            $snapshot = $this->agreementSnapshot->forRecord($record);
            $hash = $this->agreementSnapshot->hash($snapshot);
            if (! hash_equals($hash, $data->agreementHash)) {
                throw ValidationException::withMessages(['agreementHash' => 'The displayed agreement has changed. Reload this page and review it again.']);
            }

            if ($lockedShare->acknowledged_at !== null) {
                throw ValidationException::withMessages(['share' => 'This link has already been acknowledged.']);
            }

            if ($lockedShare->disputed_at !== null) {
                throw ValidationException::withMessages(['share' => 'This promise is disputed and cannot be acknowledged.']);
            }

            foreach ($obligations as $obligation) {
                $term = $terms->get($obligation->getKey());
                if (! $term instanceof ObligationChargeTerm || $obligation->moneySubject === null) {
                    continue;
                }

                $hash = $expectedHashes[$obligation->getKey()];
                $term->forceFill([
                    'terms_hash' => $hash,
                    'accepted_terms_hash' => $hash,
                    'accepted_at' => now(),
                    'accepted_name' => $data->name,
                    'mode' => $term->auto_apply_on_acceptance ? 'auto_apply' : $term->mode,
                ])->save();

                if ($term->auto_apply_on_acceptance && $term->basis === 'fixed_total') {
                    $this->generateCharges->forObligation(
                        $obligation,
                        CarbonImmutable::now($record->profile->timezone),
                    );
                }
            }

            $lockedShare->forceFill([
                'acknowledged_at' => now(),
                'acknowledged_name' => $data->name,
                'acknowledged_hash' => $data->agreementHash,
                'acknowledged_snapshot' => $snapshot,
            ])->save();
            $this->activityLogger->record(
                $record->profile,
                null,
                $lockedShare,
                'record_share_acknowledged',
                after: [
                    'record_id' => $record->getKey(),
                    'share_id' => $lockedShare->getKey(),
                    'acknowledged_name' => $data->name,
                    'acknowledged_hash' => $data->agreementHash,
                    'accepted_terms_hashes' => array_values($expectedHashes),
                ],
            );

            $recipients = $this->recipients->forRecord($record, NotificationType::ShareAccepted);
            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new ShareAcceptedNotification([
                    'profile_id' => $record->profile->getKey(),
                    'record_id' => $record->getKey(),
                    'title' => $record->title,
                    'share_id' => $lockedShare->getKey(),
                    'actor_name' => $data->name,
                ]));
            }

            return $lockedShare->refresh();
        });
    }
}
