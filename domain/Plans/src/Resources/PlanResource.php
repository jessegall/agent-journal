<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesCreator;
use App\Records\Concerns\IncludesProjectRecord;
use App\Records\Concerns\IncludesRecordDescription;
use App\Records\ProjectRecordMetadata;
use App\Records\RecordDescription;
use Domain\Plans\Data\Concerns\IncludesActiveTaskCounts;
use Domain\Plans\Data\Concerns\IncludesTaskCounts;
use Domain\Plans\Dtos\PlanProgress;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A plan as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class PlanResource extends Resource
{
    use IncludesActiveTaskCounts;
    use IncludesCreator;
    use IncludesProjectRecord;
    use IncludesRecordDescription;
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
