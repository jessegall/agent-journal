<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatQuestionAnswer;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Generator;
use PhpOption\None;

/**
 * Answers the question and writes the answer in the chat, in one transaction.
 */
#[Handles(CreateChatQuestionAnswerCommand::class)]
final readonly class CreateChatQuestionAnswerHandler extends CommandHandler
{
    /**
     * Answers the question and writes the answer in the chat, and gives back the message that carries it.
     *
     * @return Generator<int, AtomicCommandBatch, MessageResource, MessageResource>
     */
    public function handle(CreateChatQuestionAnswerCommand $command): Generator
    {
        return yield $this->atomic(self::stepsOf($command));
    }

    /**
     * The message that carries an answer to a question back into the chat.
     */
    public static function answerTextOf(int $questionNumber, string $answer): string
    {
        return "Answer to question {$questionNumber}: {$answer}";
    }

    /**
     * Answers the question, then writes the answer in the chat under the question's number.
     *
     * @return Generator<int, BusMessage, mixed, void>
     */
    private static function stepsOf(CreateChatQuestionAnswerCommand $command): Generator
    {
        $questionData = UpdateQuestionData::from([
            'answer' => $command->data->answer,
            'status' => QuestionStatus::Answered,
        ]);

        $question = yield new UpdateQuestionCommand($command->questionId, $questionData);

        $body = self::answerTextOf($question->number, $command->data->answer);
        $messageData = CreateMessageData::from(['body' => $body]);

        yield new CreateMessageCommand($command->authenticatedActorId, $command->inboxId, $messageData, None::create());
    }
}
