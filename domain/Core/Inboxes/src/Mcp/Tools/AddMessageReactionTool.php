<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Some;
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
#[Name('message_reactions_add')]
#[Policy(Inbox::class, Authorize::Read)]
#[SafeWithOutsiders(chatField: new Some('inbox'))]
#[UseWords('inboxes.mcp.tools.add_message_reaction.done')]
#[Description('inboxes.mcp.tools.add_message_reaction.description')]
final class AddMessageReactionTool extends MessageReactionTool
{
    protected string $command = AddMessageReactionCommand::class;
}
