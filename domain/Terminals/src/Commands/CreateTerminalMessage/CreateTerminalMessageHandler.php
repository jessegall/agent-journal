<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\CreateTerminalMessage;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Contracts\TaggedReply;

#[Handles(CreateTerminalMessageCommand::class)]
final readonly class CreateTerminalMessageHandler extends CommandHandler
{
    public function __construct(
        private CurrentActor $current,
        private CurrentRun $run,
        private InboxesApi $inboxes,
        private TaggedReply $replies,
    ) {}

    /**
     * Writes the message as the writer, as the reply of its turn when it closed a turn the journal let stop in this chat
     * or holds a reply command, then has each reader read it.
     */
    public function handle(CreateTerminalMessageCommand $command): MessageHeader
    {
        $turn = $this->run->origin()
            ->filter($this->isTurnOfWriter($command, ?))
            ->filter(static fn (): bool => $command->isTurnReply);

        $message = $this->current->actingAs(
            $command->writerId,
            fn (): MessageHeader => $this->inboxes->send(
                $command->inboxId,
                $command->data->body,
                $command->repliesToMessageId,
                origin: $turn,
                files: $command->data->files,
                copy: $command->copy,
            ),
        );

        $versions = [$message->id => $message->version];

        foreach ($command->readerIds as $readerId) {
            $this->current->actingAs($readerId, fn () => $this->inboxes->read($message->inboxId, $versions));
        }

        return $message;
    }

    /**
     * Whether the run is the writer's and works in the command's chat, or the words hold a reply command, which the
     * reply of a turn reads wherever it goes.
     */
    private function isTurnOfWriter(CreateTerminalMessageCommand $command, RunOrigin $origin): bool
    {
        if ($origin->actorId !== $command->writerId) {
            return false;
        }

        return $origin->subject === InboxSubject::of($command->inboxId)
            || $this->replies->textOf($command->data->body)->replies !== [];
    }
}
