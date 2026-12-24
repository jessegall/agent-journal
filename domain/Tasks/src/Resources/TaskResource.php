<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Enums\TaskHolding;
use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Tasks\Contracts\TaskContract;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\TaskLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A task as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class TaskResource extends JournalResource implements ActionNotice, CreatedNotice, TaskContract
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $holderActorId
     * @param  Option<string>  $giverActorId
     * @param  Option<string>  $projectId
     * @param  TaskHolding  $holding
     * @param  int  $holderRevision
     * @param  TaskPlace  $place
     * @param  int  $projectChanges
     * @param  int  $number
     * @param  string  $title
     * @param  Option<string>  $brief
     * @param  TaskStatus  $status
     * @param  Option<string>  $outcome
     * @param  Option<string>  $startedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<TaskLogResource>  $lastLog
     * @param  Option<Collection<int, TaskLogResource>>  $logs
     * @param  int  $priority
     * @param  Option<int>  $complexity
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $holderActorId,
        public readonly Option $giverActorId,
        public readonly Option $projectId,
        public readonly TaskHolding $holding,
        public readonly int $holderRevision,
        public readonly TaskPlace $place,
        public readonly int $projectChanges,
        public readonly int $number,
        public readonly string $title,
        public readonly Option $brief,
        public readonly TaskStatus $status,
        public readonly Option $outcome,
        public readonly Option $startedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(TaskLog::class)]
        public readonly Option $lastLog,
        #[RelatedResourceOf(TaskLog::class)]
        public readonly Option $logs,
        public readonly int $priority,
        public readonly Option $complexity,
    ) {}

    /**
     * What the user reads once the task is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('tasks.resource.created_notice', ['number' => $this->number]);
    }

    /**
     * The notice that says where the task now stands.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('tasks.resource.action_notice', [
            'number' => $this->number,
            'label' => $this->status->label(),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function statusLabel(): string
    {
        return $this->status->label();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasEnded(): bool
    {
        return $this->status->isEnded();
    }
}
