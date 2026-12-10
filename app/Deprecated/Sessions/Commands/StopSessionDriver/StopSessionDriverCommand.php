<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\StopSessionDriver;

use App\Deprecated\Sessions\SessionCommand;

/**
 * The generation's provider is gone, or idled past its deadline, so a later turn starts a new one. The driver owner
 * runs it when a provider ends, and the idle stop and its sweep when a deadline comes.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class StopSessionDriverCommand extends SessionCommand
{
    /**
     * @param  string|null  $idleDeadline  the idle deadline, as ISO 8601, a stop for idling was scheduled for; none for
     *                                     a provider that is gone
     */
    public function __construct(
        public string $sessionId,
        public string $generation,
        public string|null $idleDeadline = null,
    ) {}
}
