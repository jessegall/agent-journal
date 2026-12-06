<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use App\Records\Concerns\IncludesNumberFields;
use App\Records\RecordNumber;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class TaskResource extends Resource
{
    use IncludesNumberFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly RecordNumber $recordNumber,
        public readonly string $title,
        public readonly string $brief,
        public readonly string $creatorType,
        #[Ulid]
        public readonly string $creatorId,
        public readonly int $revision,
        public readonly TaskStatus $status,
        public readonly int $runNumber,
        public readonly string|null $resultNote,
        public readonly string|null $blockReason,
        public readonly string|null $cancelReason,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
        #[Ulid]
        public readonly string $projectId,
    ) {}
}
