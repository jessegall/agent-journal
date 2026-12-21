<?php

declare(strict_types=1);

namespace Domain\Comments\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a comment is refused.
 */
final class CommentRefused extends DomainRefusal
{
    /**
     * The refusal of a reply written for another record than the comment it answers is on.
     */
    public static function replyOnSecondRecord(int $number): self
    {
        return new self('comment.reply_on_other_record', __('comments.refused.reply_on_other_record', [
            'number' => $number,
        ]));
    }

    /**
     * The refusal of words that stand in the text more than once, so nobody can tell which of them are meant.
     */
    public static function quotedMoreThanOnce(int $count): self
    {
        return new self('comment.quoted_more_than_once', __('comments.refused.quoted_more_than_once', [
            'count' => $count,
        ]));
    }

    /**
     * The refusal of dealing with a reply, which goes with the comment that starts its talk.
     */
    public static function replyResolved(int $number, string $parentId): self
    {
        return new self('comment.reply_resolved', __('comments.refused.reply_resolved', [
            'number' => $number,
            'parent' => $parentId,
        ]));
    }

    /**
     * The refusal of moving a reply to another record than the comment it answers is on.
     */
    public static function replyMoved(int $number): self
    {
        return new self('comment.reply_moved', __('comments.refused.reply_moved', ['number' => $number]));
    }
}
