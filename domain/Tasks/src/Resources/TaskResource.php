<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesCreator;
use App\Agents\Resources\AgentFocusResource;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Records\Concerns\IncludesProjectRecord;
use App\Records\Concerns\IncludesRecordDescription;
use App\Records\Models\NumberGroup;
use App\Records\ProjectRecordMetadata;
use App\Records\RecordDescription;
use App\Records\Resources\NumberGroupResource;
use Domain\Tasks\Enums\TaskStatus;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class TaskResource extends Resource
{
    use IncludesCreator;
    use IncludesProjectRecord;
    use IncludesRecordDescription;

    /**
     * @param  Collection<int, AgentFocusResource>  $agentFocuses
     * @param  Collection<int, TaskDependencyResource>  $dependentWaits
     * @param  Collection<int, TaskHistoryEntryResource>  $historyEntries
     * @param  Collection<int, TaskLogEntryResource>  $logEntries
     * @param  RelatedResource<NumberGroupResource>  $numberGroup
     * @param  Collection<int, TaskStartWaitResource>  $openStartWaits
     * @param  RelatedResource<ProjectResource>  $project
     * @param  Collection<int, TaskRunResource>  $runs
     * @param  Collection<int, TaskStartWaitResource>  $startWaits
     * @param  Collection<int, TaskStartWaitResource>  $startWaitsForReview
     * @param  Collection<int, TaskVerificationResource>  $verifications
     * @param  Collection<int, TaskDependencyResource>  $waits
     */
    public function __construct(
        #[Hidden]
        public readonly ProjectRecordMetadata $projectRecord,
        #[Hidden, MapInputName('recordDescription')]
        public readonly RecordDescription $description,
        #[Hidden]
        public readonly ActorReference $creator,
        public readonly TaskStatus $status,
        public readonly int $runNumber,
        public readonly string|null $resultNote = null,
        public readonly string|null $blockReason = null,
        public readonly string|null $cancelReason = null,
        #[DataCollectionOf(AgentFocusResource::class)]
        public readonly Collection $agentFocuses = new Collection(),
        #[DataCollectionOf(TaskDependencyResource::class)]
        public readonly Collection $dependentWaits = new Collection(),
        #[DataCollectionOf(TaskHistoryEntryResource::class)]
        public readonly Collection $historyEntries = new Collection(),
        #[DataCollectionOf(TaskLogEntryResource::class)]
        public readonly Collection $logEntries = new Collection(),
        #[RelatedResourceOf(NumberGroup::class)]
        public readonly RelatedResource $numberGroup = new RelatedResource(),
        #[DataCollectionOf(TaskStartWaitResource::class)]
        public readonly Collection $openStartWaits = new Collection(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[DataCollectionOf(TaskRunResource::class)]
        public readonly Collection $runs = new Collection(),
        #[DataCollectionOf(TaskStartWaitResource::class)]
        public readonly Collection $startWaits = new Collection(),
        #[DataCollectionOf(TaskStartWaitResource::class)]
        public readonly Collection $startWaitsForReview = new Collection(),
        #[DataCollectionOf(TaskVerificationResource::class)]
        public readonly Collection $verifications = new Collection(),
        #[DataCollectionOf(TaskDependencyResource::class)]
        public readonly Collection $waits = new Collection(),
    ) {}
}
