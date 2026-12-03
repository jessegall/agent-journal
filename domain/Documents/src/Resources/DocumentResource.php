<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use Carbon\CarbonImmutable;
use Domain\Documents\Enums\AttentionStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class DocumentResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string|null $projectId,
        #[Ulid]
        public readonly string $numberGroupId,
        public readonly int $number,
        public readonly string $creatorType,
        #[Ulid]
        public readonly string $creatorId,
        public readonly AttentionStatus $attention,
        #[Ulid]
        public readonly string|null $currentRevisionId,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
