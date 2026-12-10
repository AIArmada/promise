<?php

declare(strict_types=1);

namespace App\Features\PromiseTracker\Domain\Queries;

use App\Features\PromiseTracker\Domain\StringNormalizer;
use App\Features\PromiseTracker\Models\FinancialProfile;
use App\Features\PromiseTracker\Models\User;

final readonly class ProfileTotals
{
    public function __construct(private MoneyBalanceQuery $moneyBalanceQuery) {}

    /**
     * @param  list<string>|null  $recordIds
     * @return array{to_pay: array<string, int>, to_receive: array<string, int>}
     */
    public function forProfile(FinancialProfile $profile, User $viewer, ?array $recordIds = null): array
    {
        /** @var array{to_pay: array<string, int>, to_receive: array<string, int>} $totals */
        $totals = ['to_pay' => [], 'to_receive' => []];

        foreach ($this->moneyBalanceQuery->totalsForProfile($profile, $viewer, $recordIds) as $row) {
            $bucket = $row->bucket === 'to_pay' ? 'to_pay' : 'to_receive';
            $currency = StringNormalizer::uppercase((string) $row->currency);
            $totals[$bucket][$currency] = ($totals[$bucket][$currency] ?? 0) + (int) $row->total;
        }

        return [
            'to_pay' => $totals['to_pay'],
            'to_receive' => $totals['to_receive'],
        ];
    }
}
