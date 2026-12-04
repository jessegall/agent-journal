<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Support\MarkdownText;
use Domain\Comments\Data\CommentDetails;
use Domain\Comments\Models\Comment;

/**
 * How a comment becomes the details it is shown with; kept out of the exported Data class.
 */
final readonly class CommentDetailsFactory
{
    /**
     * A comment as it is shown, named by its author's label, its text also as safe HTML.
     */
    public static function details(Comment $comment, string $authorLabel): CommentDetails
    {
        $commentResource = $comment->asResource();

        $createdAt = $commentResource->createdAt;
        $bodyHtml = MarkdownText::safeHtmlOf($commentResource->body);

        return new CommentDetails(
            $commentResource->id,
            $commentResource->authorType,
            $commentResource->authorId,
            $authorLabel,
            $createdAt,
            $commentResource->body,
            $bodyHtml,
        );
    }
}
