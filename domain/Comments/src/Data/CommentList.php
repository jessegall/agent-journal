<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use Domain\Comments\Casts\CommentViewsCast;
use Inertia\ScrollMetadata;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of a record's comments, oldest first: the comment it starts after, and the id to read on after, when there
 * are more.
 *
 * @deprecated
 */
#[TypeScript]
final class CommentList extends Data
{
    /**
     * The input that names the comment a later page starts after.
     */
    public const string PAGE = 'commentsAfter';

    /**
     * @param  list<RecordCommentView|TextCommentView>  $comments
     */
    public function __construct(
        #[MapName('items')]
        #[WithCast(CommentViewsCast::class)]
        public readonly array $comments,
        public readonly string|null $after = null,
        public readonly string|null $nextAfter = null,
    ) {}

    /**
     * Where this page sits among a record's pages, for Inertia's infinite scroll of the comments.
     */
    public function scrollPages(): ScrollMetadata
    {
        return new ScrollMetadata(self::PAGE, null, $this->nextAfter, $this->after ?? 1);
    }
}
