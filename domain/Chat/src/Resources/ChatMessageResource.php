<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use Carbon\CarbonImmutable;
use Domain\Chat\Enums\ChatMessageType;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat message as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ChatMessageResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $sourceType,
        #[Ulid]
        public readonly string $sourceId,
        public readonly ChatMessageType $type,
        public readonly int $groupNumber,
        public readonly string $authorType,
        #[Ulid]
        public readonly string $authorId,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
