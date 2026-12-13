<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Http\Data\RecordActionsData;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Http\CommentReplyForm;
use Domain\Comments\Models\Comment;

/**
 * A comment's actions in its list item's menu and on its reader, built from the model.
 */
final class CommentActionsData extends RecordActionsData
{
    /**
     * Answering the comment, then deleting it.
     */
    public static function fromComment(Comment $comment): self
    {
        $reply = CommentReplyForm::of($comment->asResource());

        return self::of([])
            ->withPrimaryForm(__('comments.reply_form.label'), $reply)
            ->withDelete(DeleteCommentCommand::class, $comment->id, __('comments.actions.delete_question'), __('comments.actions.deleted'));
    }
}
