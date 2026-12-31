<?php

declare(strict_types=1);

namespace Domain\Code\Commands\ReplyToCodeComment;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Code\Models\CodeComment;
use Domain\Core\Inboxes\Contracts\InboxesApi;

/**
 * Writes the answer into the chat.
 */
#[Handles(ReplyToCodeCommentCommand::class)]
final readonly class ReplyToCodeCommentHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Writes it as a reply to the message of the comment.
     */
    public function handle(ReplyToCodeCommentCommand $command, CodeComment $comment): void
    {
        $repliesTo = new Some($comment->message_id);

        $this->inboxes->send($comment->inbox_id, $command->data->text, repliesToMessageId: $repliesTo);
    }
}
