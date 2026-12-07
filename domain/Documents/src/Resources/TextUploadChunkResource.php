<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A text upload chunk as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class TextUploadChunkResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $uploadId,
        public readonly int $position,
        public readonly string $encodedText,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
