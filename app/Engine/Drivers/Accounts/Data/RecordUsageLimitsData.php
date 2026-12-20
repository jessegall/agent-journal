<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * What an account's program reported of its subscription: the subscription's name and how much of each limit is used.
 */
final class RecordUsageLimitsData extends CommandData
{
    /**
     * @param  list<UsageLimitData>  $usageLimits
     * @param  string|Optional  $subscription
     */
    public function __construct(
        #[DataCollectionOf(UsageLimitData::class)]
        public readonly array $usageLimits,
        #[Max(64)]
        public readonly string|Optional $subscription = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<UsageLimitData>  $usageLimits
     * @param  string|Optional  $subscription
     * @return static
     */
    public static function new(
        array $usageLimits,
        string|Optional $subscription = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
