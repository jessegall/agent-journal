<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateQuestionAnswerMessage;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Data\CreateMessageData;

/**
 * Writes the answer to a question once in the chat of its mark, as the actor who gave it.
 */
#[Atomic]
final readonly class CreateQuestionAnswerMessageCommand extends ChatCommand
{
    public function __construct(
        #[Target(ChatMark::class)]
        public string $markId,
        public CreateMessageData $data,
    ) {}
}
