<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedAddress;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseTask;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A plan as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class PlanResource extends JournalResource implements ActionNotice, CreatedAddress, CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $title
     * @param  Option<string>  $brief
     * @param  PlanStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<int>  $taskCount
     * @param  Option<int>  $finishedTaskCount
     * @param  Collection<int, PhaseTaskResource>  $phaseTasks
     * @param  Collection<int, PhaseResource>  $phases
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly Option $brief,
        public readonly PlanStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $taskCount,
        public readonly Option $finishedTaskCount,
        #[RelatedResourceOf(PhaseTask::class)]
        #[DataCollectionOf(PhaseTaskResource::class)]
        public readonly Collection $phaseTasks,
        #[RelatedResourceOf(Phase::class)]
        #[DataCollectionOf(PhaseResource::class)]
        public readonly Collection $phases,
    ) {}

    /**
     * The notice that says where the plan now stands.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('plans.resource.action_notice', ['number' => $this->number, 'label' => $this->status->label()]);
    }

    /**
     * What the user reads once the plan is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('plans.resource.created_notice', ['number' => $this->number]);
    }

    /**
     * The plan's own page, which opens once the plan is created.
     */
    #[Override]
    public function createdAddress(): string
    {
        return route('plans.show', $this->id);
    }
}
