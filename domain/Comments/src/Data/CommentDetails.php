<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One comment as it is shown: who left it and when, its text and its text as safe HTML.
 */
#[TypeScript]
final class CommentDetails extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $authorType,
        #[Ulid]
        public readonly string $authorId,
        // The author as users read it: a user's or an agent's name.
        public readonly string $authorLabel,
        public readonly CarbonImmutable $createdAt,
        public readonly string $body,
        public readonly string $bodyHtml,
    ) {}
}
