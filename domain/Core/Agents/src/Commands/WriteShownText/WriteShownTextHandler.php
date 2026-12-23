<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\WriteShownText;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;

#[Handles(WriteShownTextCommand::class)]
final readonly class WriteShownTextHandler extends CommandHandler
{
    public function __construct(private CurrentActor $current, private InboxesApi $inboxes) {}

    /**
     * Writes the message as the agent.
     */
    public function handle(WriteShownTextCommand $command): MessageHeader
    {
        return $this->current->actingAs(
            $command->actorId,
            fn (): MessageHeader => $this->inboxes->sendWritten(
                $command->inboxId,
                $command->text,
                $command->writtenAt,
                $command->key,
            ),
        );
    }
}
