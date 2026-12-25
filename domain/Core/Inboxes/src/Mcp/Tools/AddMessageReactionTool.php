<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\AlwaysAvailable;
use App\Mcp\Attributes\SafeWithOutsiders;
use App\Mcp\Attributes\UseWords;
use Domain\Core\Inboxes\Attributes\WritesMessage;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[WritesMessage]
#[AlwaysAvailable]
#[SafeWithOutsiders(onlyOnThatChat: true)]
#[Name('message_reactions_add')]
#[UseWords('inboxes.mcp.tools.add_message_reaction.done')]
#[Description('inboxes.mcp.tools.add_message_reaction.description')]
#[Policy(Inbox::class, Authorize::Read)]
final class AddMessageReactionTool extends MessageReactionTool
{
    protected string $command = AddMessageReactionCommand::class;
}
