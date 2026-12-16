<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DeleteChatMark;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatMark;

#[Handles(DeleteChatMarkCommand::class)]
final readonly class DeleteChatMarkHandler extends CommandHandler
{
    /**
     * Deletes the chat mark.
     */
    public function handle(ChatMark $mark, Actor $actor): void
    {
        $mark->deleteBy($actor);
    }
}
