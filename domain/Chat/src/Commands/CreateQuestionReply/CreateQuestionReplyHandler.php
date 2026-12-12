<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateQuestionReply;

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
use Domain\Chat\Commands\CreateQuestionReply\CreateQuestionReplyCommand;

/**
 * Answers the question and writes the answer in the chat, in one transaction.
 */
#[Handles(CreateQuestionReplyCommand::class)]
final readonly class CreateQuestionReplyHandler extends CommandHandler
{
    /**
     * Answers the question and writes the answer in the chat, and gives back the message that carries it.
     *
     * @return Generator<int, AtomicCommandBatch, MessageResource, MessageResource>
     */
    public function handle(CreateQuestionReplyCommand $command): Generator
    {
        return yield $this->atomic(self::stepsOf($command));
    }

    /**
     * The message that carries an answer to a question back into the chat.
     */
    public static function replyTextOf(int $questionNumber, string $reply): string
    {
        return "Answer to question {$questionNumber}: {$reply}";
    }

    /**
     * Answers the question, then writes the answer in the chat under the question's number.
     *
     * @return Generator<int, BusMessage, mixed, void>
     */
    private static function stepsOf(CreateQuestionReplyCommand $command): Generator
    {
        $data = new UpdateQuestionData(answer: $command->data->reply, status: QuestionStatus::Answered);

        $question = yield new UpdateQuestionCommand($command->questionId, $data);

        $body = self::replyTextOf($question->number, $command->data->reply);

        yield new CreateMessageCommand(
            $command->authenticatedActorId,
            $command->inboxId,
            new CreateMessageData($body),
            None::create(),
        );
    }
}
