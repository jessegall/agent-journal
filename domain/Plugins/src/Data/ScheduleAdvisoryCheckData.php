<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\CommandData;
use Domain\Plugins\Enums\CheckoutScope;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What an agent's edits schedule a check with: the id the run gets, chosen by the state that waits for it, the project
 * and verified checkout the edits were made in, the check of the release, the grant revision it was planned on and
 * whether the checkout is shared with native subagents.
 */
final class ScheduleAdvisoryCheckData extends CommandData
{
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        #[Max(26)]
        public readonly string $projectId,
        #[Max(26)]
        public readonly string $checkoutId,
        #[Max(64)]
        public readonly string $checkKey,
        public readonly int $grantRevision,
        public readonly CheckoutScope $checkoutScope,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string $runId,
        string $projectId,
        string $checkoutId,
        string $checkKey,
        int $grantRevision,
        CheckoutScope $checkoutScope,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
