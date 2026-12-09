<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopSessionDriver;

use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;

/**
 * The generation's provider is gone, so a later turn starts a new one; only the driver owner runs it.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(StopSessionDriverHandler::class)]
final readonly class StopSessionDriverCommand extends SessionCommand
{
    public function __construct(
        public string $sessionId,
        public string $generation,
    ) {}
}
