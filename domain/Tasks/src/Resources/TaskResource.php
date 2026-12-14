<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Tasks\Enums\TaskStatus;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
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
     * @param  string  $brief
     * @param  TaskStatus  $status
     * @param  Option<string>  $outcome
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly string $brief,
        public readonly TaskStatus $status,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $outcome,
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
