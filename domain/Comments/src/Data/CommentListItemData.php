<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Comments\Models\Comment;

/**
 * A comment as an item of its list, built from the model.
 */
final class CommentListItemData extends ListPageItemData
{
    /**
     * A comment as an item of the comments list, with its number and text, and whether it answers another.
     */
    public static function fromComment(Comment $comment): ListPageItemData
    {
        $href = route('comments.show', $comment->id);

        $key = $comment->parent_comment_id->isDefined() ? 'reply_line' : 'line';
        $line = __("comments.list_item.{$key}", ['number' => $comment->number]);

        return self::of($comment->id, $comment->text, Icon::Speech, $href)->withLine($line);
    }
}
