<?php

declare(strict_types=1);

namespace Domain\Comments\Dtos\Support;

use App\Deprecated\Support\Data\RecordIdentity;
use PhpOption\Option;

/**
 * One page of a parent's public comments: the parent, how many a page holds and where the previous page ended.
 *
 * @deprecated
 */
final readonly class PublicCommentSelection
{
    public const int LARGEST_PAGE = 100;

    public function __construct(
        public RecordIdentity $parent,
        public int $limit,
        public string|null $after = null,
    ) {}

    /**
     * How many comments the page shows, between one and the largest page.
     */
    public function size(): int
    {
        return max(1, min($this->limit, self::LARGEST_PAGE));
    }

    /**
     * How many comments are read: one more than the page shows, to know whether another page follows.
     */
    public function fetched(): int
    {
        return $this->size() + 1;
    }

    /**
     * Where the previous page ended; none for the first page.
     *
     * @return Option<CommentCursor>
     */
    public function cursor(): Option
    {
        return Option::fromValue($this->after)->map(CommentCursor::fromText(...));
    }
}
