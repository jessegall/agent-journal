<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Records\Concerns\IncludesNumberFields;
use App\Records\RecordNumber;
use Carbon\CarbonImmutable;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A plan as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class PlanResource extends Resource
{
    use IncludesNumberFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly RecordNumber $recordNumber,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $title,
        public readonly string $brief,
        public readonly string $creatorType,
        #[Ulid]
        public readonly string $creatorId,
        public readonly int $revision,
        public readonly PlanType $type,
        public readonly PlanStatus $status,
        public readonly string|null $finishNote,
        public readonly string|null $cancelReason,
        public readonly int $totalTasks,
        public readonly int $finishedTasks,
        public readonly int $cancelledTasks,
        public readonly int $blockedTasks,
        public readonly int $startedTasks,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
