<?php

use App\Features\PromiseTracker\Domain\Enums\ObligationStatus;
use App\Features\PromiseTracker\Domain\Queries\RecordStatusQuery;
use App\Features\PromiseTracker\Models\Obligation;
use App\Features\PromiseTracker\Models\Record;
use Illuminate\Database\Eloquent\Relations\HasMany;

test('record status query accepts enum-casted obligation statuses', function () {
    $obligation = new Obligation(['status' => ObligationStatus::Settled]);
    $obligations = Mockery::mock(HasMany::class);
    $obligations->shouldReceive('pluck')
        ->once()
        ->with('status')
        ->andReturn(collect([$obligation->status]));

    $record = Mockery::mock(Record::class)->makePartial();
    $record->shouldReceive('obligations')
        ->once()
        ->andReturn($obligations);

    expect((new RecordStatusQuery)->forRecord($record))
        ->toBe(ObligationStatus::Settled);
});

test('record statuses derived from loaded obligations preserve precedence', function () {
    $query = new RecordStatusQuery;

    expect($query->fromStatuses([]))->toBe(ObligationStatus::Open)
        ->and($query->fromStatuses([ObligationStatus::Settled, 'settled']))->toBe(ObligationStatus::Settled)
        ->and($query->fromStatuses([ObligationStatus::Settled, 'paused']))->toBe(ObligationStatus::Paused)
        ->and($query->fromStatuses([ObligationStatus::Paused, 'disputed']))->toBe(ObligationStatus::Disputed)
        ->and($query->fromStatuses([ObligationStatus::Settled, 'open']))->toBe(ObligationStatus::Open);
});
