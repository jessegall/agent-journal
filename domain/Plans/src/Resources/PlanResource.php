<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Records\Concerns\IncludesRecordDescription;
use App\Records\RecordDescription;
use Spatie\LaravelData\Attributes\MapInputName;
use App\Records\Concerns\IncludesProjectRecord;
use App\Records\ProjectRecordMetadata;
use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesCreator;
use Domain\Plans\Data\Concerns\IncludesActiveTaskCounts;
use Domain\Plans\Data\Concerns\IncludesTaskCounts;
use Domain\Plans\Dtos\PlanProgress;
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
    use IncludesRecordDescription;
    use IncludesProjectRecord;
    use IncludesActiveTaskCounts;
    use IncludesCreator;
    use IncludesTaskCounts;

    public function __construct(
        #[Hidden]
        public readonly ProjectRecordMetadata $projectRecord,
        #[Hidden, MapInputName('recordDescription')]
        public readonly RecordDescription $description,
        #[Hidden]
        public readonly ActorReference $creator,
        public readonly PlanType $type,
        public readonly PlanStatus $status,
        public readonly string|null $finishNote,
        public readonly string|null $cancelReason,
        #[Hidden]
        public readonly PlanProgress $progress,
    ) {}
}
