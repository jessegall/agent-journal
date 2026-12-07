<?php

declare(strict_types=1);

namespace App\Notifications\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A notification receipt as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class NotificationReceiptResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $occurrenceId,
        public readonly int $sequence,
        public readonly CarbonImmutable|null $readAt = null,
        public readonly CarbonImmutable|null $hiddenAt = null,
        public readonly CarbonImmutable|null $createdAt = null,
    ) {}
}
