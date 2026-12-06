<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Support\MarkdownText;
use Domain\Comments\Data\CommentDetail;
use Domain\Comments\Resources\CommentResource;

/**
 * How a comment becomes the details it is shown with; kept out of the exported Data class.
 */
final readonly class CommentDetailsFactory
{
    /**
     * A comment as it is shown, named by its author's label, its text also as safe HTML.
     */
    public static function details(CommentResource $comment, string $authorLabel): CommentDetail
    {
        $createdAt = $comment->createdAt;
        $bodyHtml = MarkdownText::safeHtmlOf($comment->body);

        return new CommentDetail(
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
