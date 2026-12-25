<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\WriteShownText;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Dto\MessageCopy;

#[Handles(WriteShownTextCommand::class)]
final readonly class WriteShownTextHandler extends CommandHandler
{
    public function __construct(private CurrentActor $current, private InboxesApi $inboxes) {}

    /**
     * Writes the message as the agent.
     */
    public function handle(WriteShownTextCommand $command): MessageHeader
    {
        // The text only grows, so the longer one is the newer version.
        $copy = new MessageCopy(
            $command->key,
            strlen($command->text),
            $command->writtenAt,
            keepsPlace: $command->isOfStoppedTurn,
        );

        return $this->current->actingAs(
            $command->actorId,
            fn (): MessageHeader => $this->inboxes->send($command->inboxId, $command->text, copy: new Some($copy)),
        );
    }
}
