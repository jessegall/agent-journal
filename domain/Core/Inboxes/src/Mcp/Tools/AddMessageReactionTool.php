<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Engine\Bus\Command;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Reacts to a message with one emoji of the journal set.')]
final class AddMessageReactionTool extends MessageReactionTool
{
    protected string $name = 'message_reactions_add';

    /**
     * The command to run for the reaction the request names.
     */
    protected function commandFor(Request $request): Command
    {
        $inboxId = self::inboxIdOf($request);
        $messageId = self::messageIdOf($request);
        $data = MessageReactionData::from($request);

        return new AddMessageReactionCommand($inboxId, $messageId, $data);
    }
}
