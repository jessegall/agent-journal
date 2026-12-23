<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use Domain\Core\Inboxes\Attributes\WritesMessage;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[WritesMessage]
#[Name('message_reactions_remove')]
#[UseWords('inboxes.mcp.tools.remove_message_reaction.done')]
#[Description('inboxes.mcp.tools.remove_message_reaction.description')]
final class RemoveMessageReactionTool extends MessageReactionTool
{
    protected string $command = RemoveMessageReactionCommand::class;
}
