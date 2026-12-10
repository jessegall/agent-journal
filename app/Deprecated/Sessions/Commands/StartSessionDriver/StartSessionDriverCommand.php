<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\StartSessionDriver;

use App\Deprecated\Sessions\SessionCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Starts a new generation of the session's kept driver: its first, or one after the last stopped; only the driver owner runs it.
 *
 * @extends SessionCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class StartSessionDriverCommand extends SessionCommand
{
    public function __construct(
        public string $sessionId,
        public string $generation,
    ) {}
}
