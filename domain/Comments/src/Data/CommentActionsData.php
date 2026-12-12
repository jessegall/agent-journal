<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Models\Comment;

/**
 * A comment's actions, in its list item's menu, built from the model.
 */
final class CommentActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this comment?';

    private const string DELETED = 'Comment deleted.';

    /**
     * Deleting the comment, once it is confirmed.
     */
    public static function fromComment(Comment $comment): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteCommentCommand::class,
            $comment->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
