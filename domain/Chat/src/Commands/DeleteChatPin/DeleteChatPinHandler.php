<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DeleteChatPin;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatPin;
use Domain\Core\Inboxes\Contracts\InboxContract;

#[Handles(DeleteChatPinCommand::class)]
final readonly class DeleteChatPinHandler extends CommandHandler
{
    /**
     * Deletes the pin.
     */
    public function handle(Actor $actor, InboxContract $inbox, ChatPin $pin): void
    {
        $pin->deleteFrom($inbox, $actor);
    }
}
