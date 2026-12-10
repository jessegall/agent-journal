<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Deprecated\Actors\Enums\ActorAbility;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\Events\Listener;
use Domain\Chat\Commands\RecordActivityMark\RecordActivityMarkCommand;
use Domain\Chat\Enums\ActivityMarkType;
use Domain\Memory\Events\MemorySaved;

/**
 * An agent saved a memory: its chat shows a small mark naming the memory by its number.
 *
 * @deprecated
 */
final readonly class MarkMemorySaved implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(MemorySaved $event): void
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($event->owner)) {
            return;
        }

        $number = (string) $event->number;
        $this->commands->run(new RecordActivityMarkCommand($event->owner, ActivityMarkType::MemorySaved, $number));
    }
}
