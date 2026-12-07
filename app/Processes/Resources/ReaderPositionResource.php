<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Processes\Enums\InterpretationStatus;
use App\Processes\Enums\PositionPurpose;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A reader position as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ReaderPositionResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $segmentRunId,
        #[Ulid]
        public readonly string $readerRevisionId,
        public readonly PositionPurpose $purpose,
        public readonly InterpretationStatus $interpretation,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
