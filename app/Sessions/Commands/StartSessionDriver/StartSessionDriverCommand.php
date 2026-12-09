<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StartSessionDriver;

use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;
use App\Support\Data\RecordIdentity;

/**
 * Starts a new generation of the session's kept driver: its first, or one after the last stopped; only the driver owner runs it.
 *
 * @extends SessionCommand<RecordIdentity>
 */
#[HandledBy(StartSessionDriverHandler::class)]
final readonly class StartSessionDriverCommand extends SessionCommand
{
    public function __construct(
        public string $sessionId,
        public string $generation,
    ) {}
}
