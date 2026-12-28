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
     * The refusal of words that stand in the text more than once, so it is not clear which of them are meant.
     */
    public static function quotedMoreThanOnce(int $count): self
    {
        return new self('comment.quoted_more_than_once', __('comments.refused.quoted_more_than_once', [
            'count' => $count,
        ]));
    }

    /**
     * The refusal of quoted words that do not stand in the text of the record.
     */
    public static function quoteNotFound(): self
    {
        return new self('comment.quote_not_found', __('comments.refused.quote_not_found'));
    }

    /**
     * The refusal of a comment on a message that is gone or in a chat the writer may not write in.
     */
    public static function messageClosed(): self
    {
        return new self('comment.message_closed', __('comments.refused.message_closed'));
    }

    /**
     * The refusal of a comment on a record that does not exist or that the writer may not see.
     */
    public static function recordClosed(): self
    {
        return new self('comment.record_closed', __('comments.refused.record_closed'));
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
