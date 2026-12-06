<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use App\Records\Concerns\IncludesRecordDescription;
use App\Records\RecordDescription;
use Spatie\LaravelData\Attributes\MapInputName;
use App\Records\Concerns\IncludesProjectRecord;
use App\Records\ProjectRecordMetadata;
use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesCreator;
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
    use IncludesRecordDescription;
    use IncludesProjectRecord;
    use IncludesCreator;

    public function __construct(
        #[Hidden]
        public readonly ProjectRecordMetadata $projectRecord,
        #[Hidden, MapInputName('recordDescription')]
        public readonly RecordDescription $description,
        #[Hidden]
        public readonly ActorReference $creator,
        public readonly TaskStatus $status,
        public readonly int $runNumber,
        public readonly string|null $resultNote,
        public readonly string|null $blockReason,
        public readonly string|null $cancelReason,
    ) {}
}
