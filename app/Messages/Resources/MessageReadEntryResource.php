<?php

declare(strict_types=1);

namespace App\Messages\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A message read entry as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class MessageReadEntryResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $messageId,
        public readonly string $readerType,
        #[Ulid]
        public readonly string $readerId,
        public readonly CarbonImmutable $readAt,
        public readonly CarbonImmutable $lastReadAt,
    ) {}
}
