<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use App\Data\Concerns\HydratesComputedModelValue;
use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\TaskTransition;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task history entry as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class TaskHistoryEntryResource extends Resource
{
    use HydratesComputedModelValue;

    #[Computed, Ulid]
    public string $id {
        get => $this->transition->id;
    }

    #[Computed]
    public string $actorType {
        get => $this->transition->actorType;
    }

    #[Computed, Ulid]
    public string $actorId {
        get => $this->transition->actorId;
    }

    #[Computed]
    public string|null $text {
        get => $this->transition->text;
    }

    #[Computed]
    public int $sequence {
        get => $this->transition->sequence;
    }

    #[Computed]
    public int|null $runNumber {
        get => $this->transition->runNumber;
    }

    #[Computed]
    public CarbonImmutable $createdAt {
        get => $this->transition->at;
    }

    #[Computed]
    public TaskStatus $fromState {
        get => $this->transition->fromStatus;
    }

    #[Computed]
    public TaskStatus $toState {
        get => $this->transition->toStatus;
    }

    public function __construct(
        #[Hidden]
        public readonly TaskTransition $transition,
        #[Ulid]
        public readonly string $taskId,
        #[Ulid]
        public readonly string|null $taskRunId = null,
    ) {}
}
