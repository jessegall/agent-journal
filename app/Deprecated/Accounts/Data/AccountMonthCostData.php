<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The estimated US dollars the journal observed an account cost in the current UTC month, as an exact decimal, how
 * many results that is, when the month began and when the latest of them was observed.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountMonthCostData extends Data
{
    public function __construct(
        public readonly string $usd,
        public readonly int $observations,
        public readonly string $monthStart,
        public readonly string $lastObservedAt,
    ) {}
}
