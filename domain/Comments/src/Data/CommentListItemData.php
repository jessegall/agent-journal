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
     * A comment as an item of the comments list, with its number and text.
     */
    public static function fromComment(Comment $comment): ListPageItemData
    {
        $href = route('comments.show', $comment->id);

        $line = __('comments.list_item.line', ['number' => $comment->number]);

        return self::of($comment->id, $comment->text, Icon::Speech, $href)->withLine($line);
    }
}
