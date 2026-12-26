<?php

declare(strict_types=1);

namespace Domain\Core\Agents\CleanUp\Reasons;

use App\Engine\Drivers\CleanUp\Contracts\CleanUpReason;
use Override;

/**
 * The child agent works, or goes on once something it waits for is there.
 */
final readonly class AtWork implements CleanUpReason
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function text(): string
    {
        return __('agents.clean_up.at_work');
    }
}
