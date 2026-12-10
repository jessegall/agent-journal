<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use Domain\Plans\Data\Concerns\IncludesTaskCounts;
use Domain\Plans\Dtos\PlanProgress;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One phase's page: its plan, its own number and title, its task counts from the phase's tallies, whether it is the
 * plan's current phase, whether the caller may run checks now, its latest check receipt if any, and its tasks in their
 * order, a page at a time.
 *
 * @deprecated
 */
#[TypeScript]
final class PlanPhasePageTargetData extends Data
{
    use IncludesTaskCounts;

    public function __construct(
        public readonly string $planNumber,
        public readonly string $planTitle,
        public readonly string $number,
        public readonly string $title,
        #[Hidden]
        public readonly PlanProgress $progress,
        public readonly bool $isCurrent,
        public readonly bool $canRunVerifications,
        public readonly PhaseVerificationData|Optional $verificationReceipt = new Optional(),
    ) {}
}
