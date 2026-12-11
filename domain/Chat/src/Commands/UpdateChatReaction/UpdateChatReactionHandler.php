<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UpdateChatReaction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use Domain\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Inboxes\Data\MessageReactionData;
use Domain\Inboxes\Models\Message;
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
        Actor $actor,
        Message $message,
        MessageReactionData $data,
        UpdateChatReactionCommand $command,
    ): Generator {
        yield self::changeOf($message->hasReactionFrom($actor, $data->reaction), $command);
    }

    /**
     * The command that removes the reaction the actor gave, or adds the one the actor did not.
     */
    private static function changeOf(bool $isGiven, UpdateChatReactionCommand $command): Command
    {
        $actorId = $command->actorId;

        if ($isGiven) {
            return new RemoveMessageReactionCommand($actorId, $command->inboxId, $command->messageId, $command->data);
        }

        return new AddMessageReactionCommand($actorId, $command->inboxId, $command->messageId, $command->data);
    }
}
