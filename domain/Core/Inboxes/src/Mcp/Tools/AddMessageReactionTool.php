<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Reacts to a message with one emoji of the journal set.')]
final class AddMessageReactionTool extends MessageReactionTool
{
    protected string $name = 'message_reactions_add';

    protected string $command = AddMessageReactionCommand::class;
}
