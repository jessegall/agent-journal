<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\Attributes\KeptByEveryProfile;
use App\Mcp\Attributes\UseWords;
use Domain\Core\Inboxes\Attributes\WritesMessage;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[WritesMessage]
#[KeptByEveryProfile]
#[Name('message_reactions_add')]
#[UseWords('inboxes.mcp.tools.add_message_reaction.done')]
#[Description('inboxes.mcp.tools.add_message_reaction.description')]
final class AddMessageReactionTool extends MessageReactionTool
{
    protected string $command = AddMessageReactionCommand::class;
}
