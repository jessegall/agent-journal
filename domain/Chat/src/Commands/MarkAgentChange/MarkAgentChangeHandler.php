<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\MarkAgentChange;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;

#[Handles(MarkAgentChangeCommand::class)]
final readonly class MarkAgentChangeHandler extends CommandHandler
{
    /**
     * Creates the mark of the change.
     */
    public function handle(MarkAgentChangeCommand $command, Actor $actor, InboxContract $inbox): ChatMark
    {
        return ChatMark::createAgentChange($actor, $inbox, $command->change, $command->messageAt);
    }
}
