<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Records\Concerns\IncludesNumberFields;
use App\Records\RecordNumber;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A phase as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class PhaseResource extends Resource
{
    use IncludesNumberFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $planId,
        #[Ulid]
        public readonly string $projectId,
        #[Hidden]
        public readonly RecordNumber $recordNumber,
        public readonly string $title,
        public readonly int $revision,
        public readonly int $totalTasks,
        public readonly int $finishedTasks,
        public readonly int $cancelledTasks,
        public readonly int $blockedTasks,
        public readonly int $startedTasks,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
