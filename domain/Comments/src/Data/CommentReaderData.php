<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Http\Data\RecordReaderData;
use Domain\Comments\Http\CommentReplyForm;
use Domain\Comments\Models\Comment;
use PhpOption\Option;

/**
 * A comment as the reader beside its list shows it, built from the model.
 */
final class CommentReaderData extends RecordReaderData
{
    private const string READER_RECORD = 'Record';

    private const string READER_REPLIES_TO = 'Answers';

    /**
     * The comment with the record it is on, its author and its text.
     */
    public static function fromComment(Comment $comment): RecordReaderData
    {
        $replied = self::repliedNumber($comment)->map(self::commentLabel(...));
        $reply = CommentReplyForm::of($comment->asResource());

        return self::titled($comment->text)
            ->withMeta("Comment {$comment->number}")
            ->withField(self::READER_RECORD, $comment->record)
            ->withFieldWhenSet(self::READER_REPLIES_TO, $replied)
            ->withPrimaryFormAction(CommentReplyForm::LABEL, $reply);
    }

    // ----------[ Internals ]----------
    /**
     * The number of the comment this one answers; none for a comment that answers none.
     *
     * @return Option<int>
     */
    private static function repliedNumber(Comment $comment): Option
    {
        return $comment->replies_to_comment_id->flatMap(self::numberOf(...));
    }

    /**
     * A comment's name by its number.
     */
    private static function commentLabel(int $number): string
    {
        return "Comment {$number}";
    }

    /**
     * The number of a comment, when it still exists.
     *
     * @return Option<int>
     */
    private static function numberOf(string $commentId): Option
    {
        $number = Comment::query()->whereKey($commentId)->value('number');

        return Option::fromValue($number);
    }
}
