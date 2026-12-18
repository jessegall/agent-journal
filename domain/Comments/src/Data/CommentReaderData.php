<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Comments\Models\Comment;

/**
 * A comment as the reader beside its list shows it, built from the model.
 */
final class CommentReaderData extends RecordReaderData
{
    /**
     * The comment with the record it is on, its author and its text.
     */
    public static function fromComment(Comment $comment): RecordReaderData
    {
        $replied = self::repliedNumber($comment)->map(self::commentLabel(...));

        return self::titled($comment->text)
            ->withIcon(Icon::Speech)
            ->withMeta(__('comments.from_comment.with_meta', ['number' => $comment->number]))
            ->withField(__('comments.reader_record'), $comment->record)
            ->withFieldWhenSet(__('comments.reader_replies_to'), $replied);
    }

    /**
     * The number of the comment this one answers; none for a comment that answers none.
     *
     * @param  Comment  $comment
     * @return Option<int>
     */
    private static function repliedNumber(Comment $comment): Option
    {
        return $comment->replies_to_comment_id->flatMap(
            static fn (string $commentId): Option => self::numberOf($commentId, $comment->record),
        );
    }

    /**
     * A comment's name by its number.
     */
    private static function commentLabel(int $number): string
    {
        return __('comments.comment_label', ['number' => $number]);
    }

    /**
     * The number of a comment, when it still exists on the record.
     *
     * @param  string  $commentId
     * @param  string  $record
     * @return Option<int>
     */
    private static function numberOf(string $commentId, string $record): Option
    {
        $number = Comment::query()->onRecord($record)->whereKey($commentId)->value('number');

        return Option::fromValue($number);
    }
}
