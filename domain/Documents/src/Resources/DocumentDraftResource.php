<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document draft as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class DocumentDraftResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $documentId,
        public readonly string $authorType,
        #[Ulid]
        public readonly string $authorId,
        public readonly int $baseRevisionNumber,
        public readonly int $version,
        public readonly string $title,
        public readonly string $abstract,
        public readonly string $body,
        public readonly CarbonImmutable $openedAt,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
