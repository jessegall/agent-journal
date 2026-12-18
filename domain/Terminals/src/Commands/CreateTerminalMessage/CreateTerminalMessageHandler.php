<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\CreateTerminalMessage;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\MessageResource;

#[Handles(CreateTerminalMessageCommand::class)]
final readonly class CreateTerminalMessageHandler extends CommandHandler
{
    public function __construct(private CurrentActor $current, private CurrentRun $run, private InboxesApi $inboxes) {}

    /**
     * Writes the message as the writer, as the reply of its turn when it closed a turn the journal let stop in this chat,
     * then has each reader read it.
     */
    public function handle(CreateTerminalMessageCommand $command): MessageResource
    {
        $turn = $this->run->origin()
            ->filter($this->isTurnInChat($command, ?))
            ->filter(fn (): bool => $this->isTurnEnd($command));

        $message = $this->current->actingAs(
            $command->writerId,
            fn (): MessageResource => $this->written($command, $turn),
        );

        foreach ($command->readerIds as $readerId) {
            $this->current->actingAs(
                $readerId,
                fn () => $this->inboxes->readMessages($command->inboxId, [$message->id]),
            );
        }

        return $message;
    }

    /**
     * Whether it is turn end.
     */
    private function isTurnEnd(CreateTerminalMessageCommand $command): bool
    {
        return $command->isClosingWords && $this->run->isStopAccepted();
    }

    /**
     * Whether the run is the writer's, working in the command's chat.
     */
    private function isTurnInChat(CreateTerminalMessageCommand $command, RunOrigin $origin): bool
    {
        return $origin->actorId === $command->writerId && $origin->subject === InboxSubject::of($command->inboxId);
    }

    /**
     * Writes the message: the reply of the turn when it ends one, an ordinary message otherwise.
     *
     * @param  CreateTerminalMessageCommand  $command
     * @param  Option<RunOrigin>  $turn
     * @return MessageResource
     */
    private function written(CreateTerminalMessageCommand $command, Option $turn = new None()): MessageResource
    {
        foreach ($turn as $origin) {
            return $this->inboxes->createTurnReply(
                $command->inboxId,
                $origin,
                None::create(),
                $command->data->body,
                $command->data->files,
            );
        }

        return $this->inboxes->createMessage($command->inboxId, $command->data->body, $command->data->files);
    }
}
