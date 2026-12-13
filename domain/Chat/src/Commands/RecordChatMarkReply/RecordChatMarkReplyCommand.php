<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RecordChatMarkReply;

use App\Engine\Bus\Attributes\Target;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Models\ChatMark;

/**
 * Records on a question's mark the message that holds the reply to it.
 */
final readonly class RecordChatMarkReplyCommand extends ChatCommand
{
    public function __construct(
        #[Target(ChatMark::class)]
        public string $markId,
        public string $messageId,
    ) {}
}
