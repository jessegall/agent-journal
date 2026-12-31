<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Tasks\Contracts\TaskContract;
use Domain\Tasks\Dto\TaskWaitRecord;
use Domain\Tasks\Enums\OpensWhen;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\TaskLog;
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Support\Waits\TaskWaitTypes;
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
     * @param  Option<string>  $projectId
     * @param  Option<string>  $giverActorId
     * @param  Option<string>  $briefActorId
     * @param  int  $number
     * @param  string  $title
     * @param  Option<string>  $brief
     * @param  TaskStatus  $status
     * @param  Option<string>  $outcome
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  int  $priority
     * @param  Option<int>  $complexity
     * @param  Option<string>  $startedAt
     * @param  int  $projectChanges
     * @param  int  $holderRevision
     * @param  TaskHolding  $holding
     * @param  TaskPlace  $place
     * @param  Option<string>  $blockedReason
     * @param  OpensWhen  $opensWhen
     * @param  Option<string>  $endedAt
     * @param  Option<string>  $waitingSince
     * @param  Option<Collection<int, TaskLogResource>>  $importantLogs
     * @param  Option<TaskLogResource>  $lastLog
     * @param  Option<Collection<int, TaskLogResource>>  $logs
     * @param  Option<Collection<int, TaskLogResource>>  $logsInOrder
     * @param  Option<Collection<int, TaskWaitResource>>  $waits
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $holderActorId,
        public readonly Option $projectId,
        public readonly Option $giverActorId,
        public readonly Option $briefActorId,
        public readonly int $number,
        public readonly string $title,
        public readonly Option $brief,
        public readonly TaskStatus $status,
        public readonly Option $outcome,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $priority,
        public readonly Option $complexity,
        public readonly Option $startedAt,
        public readonly int $projectChanges,
        public readonly int $holderRevision,
        public readonly TaskHolding $holding,
        public readonly TaskPlace $place,
        public readonly Option $blockedReason,
        public readonly OpensWhen $opensWhen,
        public readonly Option $endedAt,
        public readonly Option $waitingSince,
        #[RelatedResourceOf(TaskLog::class)]
        public readonly Option $importantLogs,
        #[RelatedResourceOf(TaskLog::class)]
        public readonly Option $lastLog,
        #[RelatedResourceOf(TaskLog::class)]
        public readonly Option $logs,
        #[RelatedResourceOf(TaskLog::class)]
        public readonly Option $logsInOrder,
        #[RelatedResourceOf(TaskWait::class)]
        public readonly Option $waits,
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
    public function waits(): array
    {
        $kept = $this->waits->getOrThrow(RelationNotSelected::named('waits'));
        $waits = $kept->map(self::waitOf(...))->values()->all();

        if ($this->isOpenedByAUserAlone($kept)) {
            $waits[] = new TaskWaitRecord(TaskWaitTypes::USER, isMet: false, needsUser: true);
        }

        return $waits;
    }

    /**
     * Whether the task is blocked with no unmet wait left that opens it.
     *
     * @param  Collection<int, TaskWaitResource>  $kept
     * @return bool
     */
    private function isOpenedByAUserAlone(Collection $kept): bool
    {
        return $this->status === TaskStatus::Blocked
            && $kept->every(static fn (TaskWaitResource $wait): bool => $wait->isMet);
    }

    /**
     * The wait as other domains get it.
     */
    private static function waitOf(TaskWaitResource $wait): TaskWaitRecord
    {
        $needsUser = $wait->needsUser && ! $wait->isMet;

        return match ($wait->type) {
            TaskWaitTypes::TIME => new TaskWaitRecord($wait->type, $wait->isMet, $needsUser, until: $wait->value),
            TaskWaitTypes::CHECK, TaskWaitTypes::APPROVED_CHECK => new TaskWaitRecord(
                TaskWaitTypes::CHECK,
                $wait->isMet,
                $needsUser,
            ),
            default => new TaskWaitRecord($wait->type, $wait->isMet, $needsUser, new Some($wait->subjectId)),
        };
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
