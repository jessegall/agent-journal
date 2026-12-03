<?php

declare(strict_types=1);

namespace App\Messages\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A message as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class MessageResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $senderType,
        #[Ulid]
        public readonly string $senderId,
        public readonly string|null $driverKey,
        public readonly string $body,
        public readonly int $number,
        public readonly int $handlingRevision,
        public readonly CarbonImmutable|null $deliveredAt,
        public readonly CarbonImmutable|null $deliveryFailedAt,
        public readonly string|null $deliveryFailure,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
