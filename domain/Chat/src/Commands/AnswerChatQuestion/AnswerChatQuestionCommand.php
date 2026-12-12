<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\AnswerChatQuestion;

use App\Engine\Bus\Attributes\Target;
use Domain\Chat\Commands\ChatCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Questions\Data\AnswerQuestionData;

/**
 * Passes the answer to a question asked in the chat on to the question.
 */
final readonly class AnswerChatQuestionCommand extends ChatCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public string $questionId,
        public AnswerQuestionData $data,
    ) {}
}
