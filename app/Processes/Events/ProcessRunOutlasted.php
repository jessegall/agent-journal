<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\ProcessRunEvent;

/**
 * A run its agent started has gone on past the wait a quick command takes, so the agent's conversation shows it as a card.
 */
final readonly class ProcessRunOutlasted implements ProcessEvent, ProcessRunEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $processRunId,
        public ActorReference $runner,
    ) {}
}
