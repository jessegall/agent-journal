<?php

declare(strict_types=1);

namespace App\Notifications\Resources;

use App\Notifications\Enums\NotificationSourceType;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A notification occurrence as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class NotificationOccurrenceResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $occurrenceKey,
        public readonly NotificationSourceType $sourceType,
        public readonly string $targetKey,
        public readonly CarbonImmutable|null $createdAt = null,
    ) {}
}
