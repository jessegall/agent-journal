<?php

declare(strict_types=1);

namespace App\Messages\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An upload as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class UploadResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        #[Ulid]
        public readonly string|null $messageId,
        public readonly string $name,
        public readonly string $mimeType,
        public readonly int $size,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
