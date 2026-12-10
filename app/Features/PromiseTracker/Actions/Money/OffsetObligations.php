<?php

declare(strict_types=1);

namespace App\Features\PromiseTracker\Actions\Money;

use App\Features\PromiseTracker\Actions\Data\OffsetObligationsData;
use App\Features\PromiseTracker\Actions\Data\RecordMovementData;
use App\Features\PromiseTracker\Domain\Enums\Direction;
use App\Features\PromiseTracker\Domain\Enums\MoneyEntry;
use App\Features\PromiseTracker\Domain\Enums\ObligationStatus;
use App\Features\PromiseTracker\Domain\Enums\PartyRole;
use App\Features\PromiseTracker\Domain\Enums\SubjectType;
use App\Features\PromiseTracker\Domain\Queries\OutstandingBalance;
use App\Features\PromiseTracker\Models\MoneyMovement;
use App\Features\PromiseTracker\Models\Obligation;
use App\Features\PromiseTracker\Models\Record;
use App\Features\PromiseTracker\Models\RecordParty;
use App\Features\PromiseTracker\Models\User;
use App\Features\PromiseTracker\Persistence\ConfirmedMovementWriter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class OffsetObligations
{
    public function __construct(
        private readonly OutstandingBalance $outstandingBalance,
        private readonly ConfirmedMovementWriter $writer,
    ) {}

    /** @return array{payable: MoneyMovement, receivable: MoneyMovement} */
    public function handle(User $user, OffsetObligationsData $data): array
    {
        return DB::transaction(function () use ($user, $data): array {
            $ids = [$data->payableObligationId, $data->receivableObligationId];
            $recordIds = Obligation::query()->whereIn('id', $ids)->pluck('record_id')->unique()->all();
            Record::query()->whereIn('id', $recordIds)->orderBy('id')->lockForUpdate()->get();
            $locked = Obligation::query()
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->with(['record.profile', 'moneySubject'])
                ->get()
                ->keyBy(fn (Obligation $obligation): string => (string) $obligation->getKey());
            $payable = $locked->get($data->payableObligationId);
            $receivable = $locked->get($data->receivableObligationId);

            if (! $payable instanceof Obligation || ! $receivable instanceof Obligation) {
                throw ValidationException::withMessages(['obligations' => 'Choose two available promises.']);
            }

            Gate::forUser($user)->authorize('recordMovement', $payable);
            Gate::forUser($user)->authorize('recordMovement', $receivable);

            if ($payable->record->profile_id !== $receivable->record->profile_id
                || $payable->record->is_archived
                || $receivable->record->is_archived
                || $payable->shares()->exists()
                || $receivable->shares()->exists()
                || $payable->subject_type !== SubjectType::Money
                || $receivable->subject_type !== SubjectType::Money
                || $payable->moneySubject?->currency !== $data->currency
                || $receivable->moneySubject?->currency !== $data->currency) {
                throw ValidationException::withMessages(['obligations' => 'Offsets require unarchived, unsplit money promises in the same profile and currency.']);
            }

            $payablePartyId = $this->primaryCounterpartyId($payable);
            $receivablePartyId = $this->primaryCounterpartyId($receivable);
            if ($payablePartyId === null || $payablePartyId !== $receivablePartyId) {
                throw ValidationException::withMessages(['obligations' => 'Offsets must be between promises with the same primary party.']);
            }

            $this->outstandingBalance->forget($payable);
            $this->outstandingBalance->forget($receivable);
            $payableBalance = $this->outstandingBalance->forObligation($payable)[$data->currency] ?? 0;
            $receivableBalance = $this->outstandingBalance->forObligation($receivable)[$data->currency] ?? 0;
            if ($payable->status !== ObligationStatus::Open || $receivable->status !== ObligationStatus::Open
                || $payableBalance === 0 || $receivableBalance === 0
                || $payable->direction->forBalance($payableBalance) !== Direction::Payable
                || $receivable->direction->forBalance($receivableBalance) !== Direction::Receivable) {
                throw ValidationException::withMessages(['obligations' => 'Offsets require open promises with opposite current balance directions.']);
            }

            if ($data->amountMinor > min(abs($payableBalance), abs($receivableBalance))) {
                throw ValidationException::withMessages(['amount' => 'The offset cannot exceed either outstanding balance.']);
            }

            if ($data->occurredOn > today($payable->record->profile->timezone)->toDateString()) {
                throw ValidationException::withMessages(['occurredOn' => 'An offset cannot be recorded in the future.']);
            }

            $payableMovement = $this->writer->handle(
                $user,
                $payable,
                RecordMovementData::confirmed(
                    $data->amountMinor,
                    $data->currency,
                    MoneyEntry::Offset,
                    $data->occurredOn,
                    calculation: ['counterparty_agreement_attested' => true],
                    activityAction: 'offset_applied',
                ),
            );
            $receivableMovement = $this->writer->handle(
                $user,
                $receivable,
                RecordMovementData::confirmed(
                    $data->amountMinor,
                    $data->currency,
                    MoneyEntry::Offset,
                    $data->occurredOn,
                    calculation: ['counterparty_agreement_attested' => true],
                    activityAction: 'offset_applied',
                ),
            );

            $payableMovement->forceFill(['linked_movement_id' => $receivableMovement->getKey()])->save();
            $receivableMovement->forceFill(['linked_movement_id' => $payableMovement->getKey()])->save();

            return ['payable' => $payableMovement->refresh(), 'receivable' => $receivableMovement->refresh()];
        });
    }

    private function primaryCounterpartyId(Obligation $obligation): ?string
    {
        return RecordParty::query()
            ->where('record_id', $obligation->record_id)
            ->where('role', PartyRole::Counterparty->value)
            ->where('is_primary', true)
            ->value('party_id');
    }
}
