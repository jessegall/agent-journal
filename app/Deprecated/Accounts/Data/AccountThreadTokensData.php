<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The newest thread token count of an account's current sign-in: the thread's total, the parts of it the driver
 * reported, the last turn's total, and when it was observed.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountThreadTokensData extends Data
{
    public function __construct(
        public readonly int $total,
        public readonly int|null $input,
        public readonly int|null $cachedInput,
        public readonly int|null $output,
        public readonly int|null $reasoningOutput,
        public readonly int|null $lastTurnTotal,
        public readonly string $observedAt,
    ) {}
}
