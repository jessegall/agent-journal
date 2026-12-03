<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Actors\DefaultInboxes;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Sequences\Events\SequenceStarted;

/**
 * Once a sequence run's start is committed, it shows once in the follower's own chat, as an event whose card reads
 * the run.
 */
final readonly class RecordSequenceEvent implements Listener
{
    public function __construct(private CommandBus $commands, private DefaultInboxes $inboxes) {}

    public function handle(SequenceStarted $event): void
    {
        $run = $event->run();

        $inboxId = $this->inboxes->idOf($event->follower());

        $this->commands->run(new CreateChatMessageCommand(
            $inboxId,
            $run->type,
            $run->id,
            ChatMessageType::Event,
        ));
    }
}
