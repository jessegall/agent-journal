<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\AnswerChatQuestion;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Chat\Models\ChatMark;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Generator;

#[Handles(AnswerChatQuestionCommand::class)]
final readonly class AnswerChatQuestionHandler extends CommandHandler
{
    /**
     * Answers the question once the chat proves to hold it.
     *
     * @return Generator<int, BusMessage, mixed, void>
     */
    public function handle(AnswerChatQuestionCommand $command): Generator
    {
        ChatMark::assertHoldsQuestion($command->inboxId, $command->questionId);

        yield new AnswerQuestionCommand($command->questionId, $command->data);
    }
}
