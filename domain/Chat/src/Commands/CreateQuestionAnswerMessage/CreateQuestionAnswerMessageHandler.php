<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateQuestionAnswerMessage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\InboxesApi;

#[Handles(CreateQuestionAnswerMessageCommand::class)]
final readonly class CreateQuestionAnswerMessageHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Writes the answer and records it on the mark in one transaction; a mark that holds an answer is left alone.
     */
    public function handle(CreateQuestionAnswerMessageCommand $command, ChatMark $mark): ChatMark
    {
        if ($mark->holdsReply()) {
            return $mark;
        }

        $message = $this->inboxes->createMessage($mark->inbox_id, $command->data);

        $mark->recordReply($message->id);

        return $mark;
    }
}
