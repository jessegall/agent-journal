<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UpdateChatMark;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Models\ChatMark;

#[Handles(UpdateChatMarkCommand::class)]
final readonly class UpdateChatMarkHandler extends CommandHandler
{
    /**
     * Gives the mark the detail.
     */
    public function handle(ChatMark $mark, UpdateChatMarkData $data): ChatMark
    {
        $mark->updateWith($data);

        return $mark;
    }
}
