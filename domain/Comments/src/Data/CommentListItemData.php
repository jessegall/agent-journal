<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
use Domain\Comments\Models\Comment;

/**
 * A comment as an item of its list, built from the model.
 */
final class CommentListItemData extends ListPageItemData
{
    /**
     * A comment as an item of the comments list, with its number and text.
     */
    public static function fromComment(Comment $comment): ListPageItemData
    {
        $href = route('comments.show', $comment->id);

        return self::of(
            $comment->id,
            "#{$comment->number} {$comment->text}",
            Icon::Speech,
            $href,
        );
    }
}
