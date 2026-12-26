<?php

declare(strict_types=1);

namespace Domain\Core\Agents\CleanUp\Reasons;

use App\Engine\Drivers\CleanUp\Contracts\CleanUpReason;
use Override;

/**
 * The agent above the child agent or a user chose that it stays.
 */
final readonly class Kept implements CleanUpReason
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function text(): string
    {
        return __('agents.clean_up.kept');
    }
}
