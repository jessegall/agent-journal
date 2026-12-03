<?php

declare(strict_types=1);

namespace Domain\Comments\Resources;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A comment anchor as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class CommentAnchorResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $commentId,
        public readonly string $versionLabel,
        public readonly string $anchorType,
        public readonly int|null $sectionNumber,
        public readonly int $firstLine,
        public readonly int $lastLine,
        public readonly string|null $quote,
        public readonly int|null $startOffset,
        public readonly int|null $endOffset,
    ) {}
}
