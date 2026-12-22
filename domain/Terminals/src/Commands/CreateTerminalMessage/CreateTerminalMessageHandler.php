<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\CreateTerminalMessage;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;

#[Handles(CreateTerminalMessageCommand::class)]
final readonly class CreateTerminalMessageHandler extends CommandHandler
{
    public function __construct(private CurrentActor $current, private CurrentRun $run, private InboxesApi $inboxes) {}

    /**
     * Writes the message as the writer, as the reply of its turn when it closed a turn the journal let stop in this chat,
     * then has each reader read it.
     */
    public function handle(CreateTerminalMessageCommand $command): MessageHeader
    {
        $turn = $this->run->origin()
            ->filter($this->isTurnInChat($command, ?))
            ->filter(static fn (): bool => $command->isTurnReply);

        $message = $this->current->actingAs(
            $command->writerId,
            fn (): MessageHeader => $this->inboxes->send(
                $command->inboxId,
                $command->data->body,
                $command->repliesToMessageId,
                origin: $turn,
                writtenAt: $command->writtenAt,
                files: $command->data->files,
            ),
        );

        foreach ($command->readerIds as $readerId) {
            $this->current->actingAs(
                $readerId,
                fn (): Option => $this->inboxes->findMessageById($message->id),
            );
        }

        return $message;
    }

    /**
     * Whether the run is the writer's, working in the command's chat.
     */
    private function isTurnInChat(CreateTerminalMessageCommand $command, RunOrigin $origin): bool
    {
        return $origin->actorId === $command->writerId && $origin->subject === InboxSubject::of($command->inboxId);
    }
}
