<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RefuseChatMark;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Data\RefuseChatMarkData;
use Domain\Chat\Models\ChatMark;

#[Handles(RefuseChatMarkCommand::class)]
final readonly class RefuseChatMarkHandler extends CommandHandler
{
    /**
     * Marks the call as refused.
     */
    public function handle(ChatMark $mark, RefuseChatMarkData $data): ChatMark
    {
        $mark->refuse($data);

        return $mark;
    }
}
