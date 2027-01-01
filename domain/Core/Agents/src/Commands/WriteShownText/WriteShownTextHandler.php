<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\WriteShownText;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Core\Agents\Support\HeldBackMessages;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\TaggedReply;
use Domain\Core\Inboxes\Contracts\TurnMessagesReader;
use Domain\Core\Inboxes\Dto\MessageCopy;

#[Handles(WriteShownTextCommand::class)]
final readonly class WriteShownTextHandler extends CommandHandler
{
    public function __construct(
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private TaggedReply $replies,
        private TurnMessagesReader $turnMessages,
    ) {}

    /**
     * Writes the text as the agent, with each block of a reply command where it names.
     */
    public function handle(WriteShownTextCommand $command): void
    {
        $this->current->actingAs($command->actorId, fn () => $this->write($command));
    }

    /**
     * Writes the text of the command.
     */
    private function write(WriteShownTextCommand $command): void
    {
        if ($this->replies->textOf($command->text)->replies !== []) {
            $this->inboxes->sendTagged(
                $command->inboxId,
                $command->text,
                $command->runId,
                $this->turnMessages->takenBy($command->inboxId, $command->actorId)->getOrElse([]),
                $command->writtenAt,
                $command->key,
                $command->writtenForActorId,
            );

            return;
        }

        // The text only grows, so the longer one is the newer version.
        $copy = new MessageCopy(
            $command->key,
            strlen($command->text),
            $command->writtenAt,
            isGrowing: true,
            writtenForActorId: $command->writtenForActorId,
            isNarration: $command->isNarration,
        );

        $send = $this->inboxes->send($command->inboxId, $command->text, copy: new Some($copy), ...);

        HeldBackMessages::unlessHeldBack($send);
    }
}
