<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An agent was shown that a process it started ended, so it needs no notice of that end.
 */
final readonly class ProcessEndShown implements BusMessage
{
    public function __construct(
        public string $processId,
        public string $actorId,
    ) {}
}
