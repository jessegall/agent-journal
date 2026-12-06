<?php

declare(strict_types=1);

namespace Domain\Sequences\Resources;

use App\Records\Concerns\IncludesNumberFields;
use App\Records\RecordNumber;
use Carbon\CarbonImmutable;
use Domain\Sequences\Enums\SequenceRunStatus;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A sequence run as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class SequenceRunResource extends Resource
{
    use IncludesNumberFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly RecordNumber $recordNumber,
        #[Ulid]
        public readonly string|null $sequenceId,
        public readonly string $name,
        public readonly int $currentStep,
        public readonly SequenceRunStatus $status,
        public readonly string|null $actorType,
        #[Ulid]
        public readonly string|null $actorId,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
