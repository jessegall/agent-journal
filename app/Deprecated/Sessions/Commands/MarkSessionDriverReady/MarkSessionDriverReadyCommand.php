<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\MarkSessionDriverReady;

use App\Deprecated\Sessions\SessionCommand;

/**
 * The generation's provider reads its stdio, in the session it resumes under the id; only the driver owner runs it.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class MarkSessionDriverReadyCommand extends SessionCommand
{
    public function __construct(
        public string $sessionId,
        public string $resumeId,
        public string $generation,
    ) {}
}
