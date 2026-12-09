<?php

declare(strict_types=1);

namespace App\Sessions\Commands\MarkSessionDriverReady;

use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;

/**
 * The generation's provider reads its stdio, in the session it resumes under the id; only the driver owner runs it.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(MarkSessionDriverReadyHandler::class)]
final readonly class MarkSessionDriverReadyCommand extends SessionCommand
{
    public function __construct(
        public string $sessionId,
        public string $resumeId,
        public string $generation,
    ) {}
}
