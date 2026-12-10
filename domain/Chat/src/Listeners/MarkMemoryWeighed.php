<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Deprecated\Actors\Enums\ActorAbility;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\Events\Listener;
use Domain\Chat\Commands\RecordActivityMark\RecordActivityMarkCommand;
use Domain\Chat\Enums\ActivityMarkType;
use Domain\Memory\Events\MemoryWeighed;

/**
 * An agent weighed a memory: its chat shows a small mark naming the memory by its number.
 *
 * @deprecated
 */
final readonly class MarkMemoryWeighed implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(MemoryWeighed $event): void
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($event->owner)) {
            return;
        }

        $number = (string) $event->number;
        $this->commands->run(new RecordActivityMarkCommand($event->owner, ActivityMarkType::MemoryWeighed, $number));
    }
}
