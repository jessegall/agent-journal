<?php

declare(strict_types=1);

namespace Domain\Problems\Support;

use App\Inboxes\Contracts\ProblemHandoff;
use Domain\Problems\Exceptions\ProblemRefused;

/**
 * The conversation while a handoff destination is not installed: every call refuses before an agent or a message is made.
 *
 * @deprecated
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

    public function urlOf(string $inboxId): string
    {
        throw ProblemRefused::helpUnavailable();
    }
}
