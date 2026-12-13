<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RecordChatMarkReply;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatMark;

#[Handles(RecordChatMarkReplyCommand::class)]
final readonly class RecordChatMarkReplyHandler extends CommandHandler
{
    /**
     * Records the reply's message on the mark and gives the mark back.
     */
    public function handle(RecordChatMarkReplyCommand $command, ChatMark $mark): ChatMark
    {
        $mark->recordReply($command->messageId);

        return $mark;
    }
}
