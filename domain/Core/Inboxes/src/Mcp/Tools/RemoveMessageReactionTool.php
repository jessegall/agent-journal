<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('message_reactions_remove')]
#[Description('inboxes.mcp.tools.remove_message_reaction.description')]
#[UseWords('inboxes.mcp.tools.remove_message_reaction.done')]
final class RemoveMessageReactionTool extends MessageReactionTool
{
    protected string $command = RemoveMessageReactionCommand::class;
}
