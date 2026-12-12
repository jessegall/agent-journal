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
    private const string DELETE_QUESTION = 'Delete this comment?';

    private const string DELETED = 'Comment deleted.';

    /**
     * Answering the comment, then deleting it.
     */
    public static function fromComment(Comment $comment): self
    {
        $reply = CommentReplyForm::of($comment->asResource());

        return self::of([])
            ->withPrimaryForm(CommentReplyForm::LABEL, $reply)
            ->withDelete(DeleteCommentCommand::class, $comment->id, self::DELETE_QUESTION, self::DELETED);
    }
}
