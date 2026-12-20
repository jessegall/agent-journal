<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('message_reactions_add')]
#[Description('inboxes.mcp.tools.add_message_reaction.description')]
final class AddMessageReactionTool extends MessageReactionTool
{
    protected string $command = AddMessageReactionCommand::class;
}
