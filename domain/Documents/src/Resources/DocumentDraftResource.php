<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesAuthorFields;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document draft as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class DocumentDraftResource extends Resource
{
    use IncludesAuthorFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $documentId,
        #[Hidden]
        public readonly ActorReference $author,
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
