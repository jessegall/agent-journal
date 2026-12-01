<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One comment as it is shown: who left it and when, its text and its text as safe HTML.
 */
#[TypeScript]
final class CommentDetails extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $authorType,
        public readonly string $authorId,
        // The author as people read it: a person's or an agent's name.
        public readonly string $authorLabel,
        public readonly string $createdAt,
        public readonly string $body,
        public readonly string $bodyHtml,
    ) {}
}
