<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use App\Deprecated\Accounts\Enums\UsageWindowSlot;
use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One limit window of an account as its driver last reported it: the limit, the window, its used percent, its length
 * in minutes and when it resets, each only when reported, and when it was observed.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountUsageWindowData extends Data
{
    public function __construct(
        #[ExternalId('the provider')]
        public readonly string $limitId,
        public readonly UsageWindowSlot $slot,
        public readonly float|null $usedPercent,
        public readonly int|null $windowMinutes,
        public readonly string|null $resetsAt,
        public readonly string $observedAt,
    ) {}
}
