<?php

declare(strict_types=1);

namespace App\Features\PromiseTracker\Models;

use App\Features\PromiseTracker\Domain\Enums\ApiTokenAbility;
use Database\Factories\ApiTokenFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property list<string> $abilities
 * @property Carbon|null $last_used_at
 * @property-read FinancialProfile $profile
 * @property-read User $user
 */
final class ApiToken extends Model
{
    #[\Override]
    protected $table = 'api_tokens';

    /** @use HasFactory<ApiTokenFactory> */
    use HasFactory, HasUuids;

    #[\Override]
    protected $fillable = ['profile_id', 'user_id', 'name', 'token_hash', 'abilities', 'last_used_at'];

    protected function casts(): array
    {
        return ['abilities' => 'array', 'last_used_at' => 'datetime'];
    }

    public function allows(ApiTokenAbility $ability): bool
    {
        return in_array($ability->value, $this->abilities ?? [], true);
    }

    /** @return BelongsTo<FinancialProfile, $this> */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(FinancialProfile::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
