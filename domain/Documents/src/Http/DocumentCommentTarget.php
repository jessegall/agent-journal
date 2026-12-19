<?php

declare(strict_types=1);

namespace Domain\Documents\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Contracts\CommentTarget;
use Domain\Documents\Models\Document;
use Override;

/**
 * Offers Comment in the menu of a document.
 */
#[RequiresOptionalDomain(CommentsDomain::class)]
final readonly class DocumentCommentTarget extends CommentTarget
{
    #[Override]
    public static function recordClass(): string
    {
        return Document::class;
    }

    #[Override]
    public static function isLeading(): bool
    {
        return true;
    }
}
