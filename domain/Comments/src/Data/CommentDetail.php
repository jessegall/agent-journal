<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Deprecated\Support\MarkdownText;
use Carbon\CarbonImmutable;
use Domain\Comments\Resources\CommentResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One comment as it is shown: who left it and when, its text and its text as safe HTML.
 *
 * @deprecated
 */
#[TypeScript]
final class CommentDetail extends Data
{
    /**
     * @param  string  $authorLabel  The author as users read it: a user's or an agent's name.
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $authorType,
        #[Ulid]
        public readonly string $authorId,
        public readonly string $authorLabel,
        public readonly CarbonImmutable $createdAt,
        public readonly string $body,
        public readonly string $bodyHtml,
    ) {}

    /**
     * A comment as it is shown, named by its author's label, its text also as safe HTML.
     */
    public static function ofComment(CommentResource $comment, string $authorLabel): self
    {
        $createdAt = $comment->createdAt;
        $bodyHtml = MarkdownText::safeHtmlOf($comment->body);

        return new self(
            $comment->id,
            $comment->authorType,
            $comment->authorId,
            $authorLabel,
            $createdAt,
            $comment->body,
            $bodyHtml,
        );
    }
}
