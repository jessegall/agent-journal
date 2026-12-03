<?php

declare(strict_types=1);

namespace App\Messages\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A message handling as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class MessageHandlingResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $messageId,
        public readonly string $readerType,
        #[Ulid]
        public readonly string $readerId,
        public readonly bool $exclusive,
        public readonly CarbonImmutable $grantedAt,
        public readonly CarbonImmutable|null $deliveredAt,
    ) {}
}
