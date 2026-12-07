<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Processes\Enums\OutputStream;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An output chunk as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class OutputChunkResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $segmentRunId,
        public readonly OutputStream $stream,
        public readonly int $offset,
        public readonly int $length,
        #[MapInputName('checksum')]
        public readonly string $digest,
        public readonly CarbonImmutable $capturedAt,
        public readonly string $storagePath,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
