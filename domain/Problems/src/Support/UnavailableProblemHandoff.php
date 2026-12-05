<?php

declare(strict_types=1);

namespace Domain\Problems\Support;

use Domain\Problems\Contracts\ProblemHandoff;
use Domain\Problems\Exceptions\ProblemRefused;

/**
 * The conversation while a handoff destination is not installed: every call refuses before an agent or a message is made.
 */
final readonly class UnavailableProblemHandoff implements ProblemHandoff
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function assertAvailable(): void
    {
        throw ProblemRefused::helpUnavailable();
    }

    public function authorizedUrl(string $inboxId): string
    {
        throw ProblemRefused::helpUnavailable();
    }
}
