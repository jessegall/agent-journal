<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UpdateChatReaction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Models\Message;
use Generator;

#[Handles(UpdateChatReactionCommand::class)]
final readonly class UpdateChatReactionHandler extends CommandHandler
{
    /**
     * Sends the change of the actor's reaction: its removal when the actor gave it, else its addition.
     *
     * @return Generator<int, Command, mixed, void>
     */
    public function handle(
        UpdateChatReactionCommand $command,
        Actor $actor,
        Message $message,
        MessageReactionData $data,
    ): Generator {
        yield self::changeOf($message->hasReactionFrom($actor, $data->reaction), $command);
    }

    /**
     * The command that removes the reaction the actor gave, or adds the one the actor did not.
     */
    private static function changeOf(bool $isGiven, UpdateChatReactionCommand $command): Command
    {
        $authenticatedActorId = $command->authenticatedActorId;

        if ($isGiven) {
            return new RemoveMessageReactionCommand(
                $authenticatedActorId,
                $command->inboxId,
                $command->messageId,
                $command->data,
            );
        }

        return new AddMessageReactionCommand(
            $authenticatedActorId,
            $command->inboxId,
            $command->messageId,
            $command->data,
        );
    }
}
