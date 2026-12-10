<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use App\Data\Concerns\HydratesComputedModelValue;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\TaskProof;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task check as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class TaskVerificationResource extends Resource
{
    use HydratesComputedModelValue;

    #[Computed, Ulid]
    public string $id {
        get => $this->proof->id;
    }

    #[Computed]
    public string $operation {
        get => $this->proof->operation;
    }

    #[Computed]
    public int $runNumber {
        get => $this->proof->runNumber;
    }

    #[Computed, Ulid]
    public string $processRunId {
        get => $this->proof->processRunId;
    }

    #[Computed]
    public string|null $outcome {
        get => $this->proof->outcome;
    }

    #[Computed]
    public CarbonImmutable|null $boundAt {
        get => $this->proof->boundAt;
    }

    #[Computed]
    public string $callerType {
        get => $this->proof->authorType;
    }

    #[Computed, Ulid]
    public string $callerId {
        get => $this->proof->authorId;
    }

    #[Computed, Ulid]
    public string|null $resultReceiptId {
        get => $this->proof->receiptId;
    }

    #[Computed]
    public CarbonImmutable $createdAt {
        get => $this->proof->registeredAt;
    }

    /**
     * @param  RelatedResource<TaskResource>  $task
     * @param  RelatedResource<TaskRunResource>  $taskRun
     */
    public function __construct(
        #[Hidden]
        public readonly TaskProof $proof,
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
