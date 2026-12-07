<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A process event as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProcessEventResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $processRunId,
        public readonly int $sequence,
        public readonly string $type,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
