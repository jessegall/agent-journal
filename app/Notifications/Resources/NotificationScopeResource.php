<?php

declare(strict_types=1);

namespace App\Notifications\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A notification scope as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class NotificationScopeResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $scopeKey,
        public readonly string $recipientType,
        #[Ulid]
        public readonly string $recipientId,
        public readonly int $nextSequence,
        public readonly int $mutationVersion,
        public readonly int $unreadCount,
        public readonly int|null $markAllThrough,
        public readonly int $markAllAfter,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
