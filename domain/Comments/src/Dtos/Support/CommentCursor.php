<?php

declare(strict_types=1);

namespace Domain\Comments\Dtos\Support;

use Carbon\CarbonImmutable;
use Domain\Comments\Models\Comment;

/**
 * Where a page of comments ended: the written time and id of its last comment, the next page starts after it.
 *
 * @deprecated
 */
final readonly class CommentCursor
{
    private const string TIME_FORMAT = 'Y-m-d\\TH:i:s.uP';

    public function __construct(
        public CarbonImmutable $writtenAt,
        public string $id,
    ) {}

    /**
     * The cursor a previous page handed out as text.
     */
    public static function fromText(string $text): self
    {
        [$writtenAt, $id] = explode('|', $text, 2) + [1 => ''];
        $time = CarbonImmutable::parse($writtenAt);

        return new self($time, $id);
    }

    /**
     * The cursor after this comment, as the text a page hands out.
     */
    public static function textAfter(Comment $comment): string
    {
        return $comment->created_at->format(self::TIME_FORMAT).'|'.$comment->id;
    }
}
