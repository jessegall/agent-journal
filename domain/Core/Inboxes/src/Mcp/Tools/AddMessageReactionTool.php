<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Reacts to a message with one emoji of the journal set.')]
final class AddMessageReactionTool extends MessageReactionTool
{
    protected string $name = 'message_reactions_add';

    /**
     * The command to run for the reaction the request names.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $inboxId = self::inboxIdOf($request);
        $messageId = self::messageIdOf($request);
        $reaction = self::reactionOf($request);

        return new AddMessageReactionCommand($actor->getKey(), $inboxId, $messageId, $reaction);
    }
}
