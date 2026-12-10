<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use App\Data\Concerns\HydratesComputedModelValue;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\TaskLogLine;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task log entry as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class TaskLogEntryResource extends Resource
{
    use HydratesComputedModelValue;

    #[Computed, Ulid]
    public string $id {
        get => $this->line->id;
    }

    #[Computed]
    public string $actorType {
        get => $this->line->actorType;
    }

    #[Computed, Ulid]
    public string $actorId {
        get => $this->line->actorId;
    }

    #[Computed]
    public string $text {
        get => $this->line->text;
    }

    #[Computed]
    public int $sequence {
        get => $this->line->sequence;
    }

    #[Computed]
    public int $runNumber {
        get => $this->line->runNumber;
    }

    #[Computed]
    public CarbonImmutable $createdAt {
        get => $this->line->at;
    }

    /**
     * @param  RelatedResource<TaskResource>  $task
     * @param  RelatedResource<TaskRunResource>  $taskRun
     */
    public function __construct(
        #[Hidden]
        public readonly TaskLogLine $line,
        #[Ulid]
        public readonly string $taskId,
        #[Ulid]
        public readonly string $taskRunId,
        #[RelatedResourceOf(Task::class)]
        public readonly RelatedResource $task = new RelatedResource(),
        #[RelatedResourceOf(TaskRun::class)]
        public readonly RelatedResource $taskRun = new RelatedResource(),
    ) {}
}
