<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Tasks\Enums\TaskStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A task as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class TaskResource extends JournalResource implements ActionNotice, CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $title
     * @param  TaskStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $brief
     * @param  Option<string>  $outcome
     * @param  Option<TaskLogResource>  $lastLog
     * @param  Collection<int, TaskLogResource>  $logs
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly TaskStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $brief = new None(),
        public readonly Option $outcome = new None(),
        public readonly Option $lastLog = new None(),
        #[DataCollectionOf(TaskLogResource::class)]
        public readonly Collection $logs = new Collection(),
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
        return __('tasks.resource.action_notice', ['number' => $this->number, 'label' => $this->status->label()]);
    }
}
