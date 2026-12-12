<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Takes back your reaction to a message.')]
final class RemoveMessageReactionTool extends MessageReactionTool
{
    protected string $name = 'message_reactions_remove';

    protected string $command = RemoveMessageReactionCommand::class;
}
