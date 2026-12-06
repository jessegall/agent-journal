<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Records\Concerns\IncludesProjectRecord;
use App\Records\ProjectRecordMetadata;
use Domain\Plans\Data\Concerns\IncludesActiveTaskCounts;
use Domain\Plans\Data\Concerns\IncludesTaskCounts;
use Domain\Plans\Dtos\PlanProgress;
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
    use IncludesProjectRecord;
    use IncludesActiveTaskCounts;
    use IncludesTaskCounts;

    public function __construct(
        #[Hidden]
        public readonly ProjectRecordMetadata $projectRecord,
        #[Ulid]
        public readonly string $planId,
        public readonly string $title,
        public readonly int $revision,
        #[Hidden]
        public readonly PlanProgress $progress,
    ) {}
}
