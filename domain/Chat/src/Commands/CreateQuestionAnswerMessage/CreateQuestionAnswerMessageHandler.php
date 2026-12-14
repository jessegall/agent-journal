<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateQuestionAnswerMessage;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Chat\Commands\RecordChatMarkReply\RecordChatMarkReplyCommand;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\InboxesApi;
use Generator;
use PhpOption\None;

#[Handles(CreateQuestionAnswerMessageCommand::class)]
final readonly class CreateQuestionAnswerMessageHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Writes the answer and records it on the mark in one transaction; a mark that holds an answer is left alone.
     *
     * @param  CreateQuestionAnswerMessageCommand  $command
     * @param  ChatMark  $mark
     * @return Generator<int, AtomicCommandBatch, ChatMark, ChatMark>
     */
    public function handle(CreateQuestionAnswerMessageCommand $command, ChatMark $mark): Generator
    {
        if ($mark->holdsReply()) {
            return $mark;
        }

        return yield $this->atomic($this->stepsOf($command, $mark));
    }

    /**
     * Writes the message in the mark's chat, then records it on the mark.
     *
     * @param  CreateQuestionAnswerMessageCommand  $command
     * @param  ChatMark  $mark
     * @return Generator<int, BusMessage, mixed, void>
     */
    private function stepsOf(CreateQuestionAnswerMessageCommand $command, ChatMark $mark): Generator
    {
        $message = yield $this->inboxes->createMessageCommand($mark->inbox_id, $command->data, None::create());

        yield new RecordChatMarkReplyCommand($command->markId, $message->id);
    }
}
