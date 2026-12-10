<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Domains\Attributes\DependsOn;
use App\Deprecated\Resolvers\Actors\DefaultInboxHolderResolver;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Sequences\Events\SequenceStarted;
use Domain\Sequences\SequencesDomain;

/**
 * Once a sequence run's start is committed, it shows once in the follower's own chat, as an event whose card reads
 * the run.
 *
 * @deprecated
 */
#[DependsOn(SequencesDomain::class)]
final readonly class RecordSequenceEvent implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(SequenceStarted $event): void
    {
        $run = $event->run();

        $inboxId = DefaultInboxHolderResolver::forActor($event->follower())->resolve()->defaultInboxId();

        $this->commands->run(new CreateChatMessageCommand($inboxId, $run, $event->follower(), ChatMessageType::Event));
    }
}
