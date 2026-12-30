<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedAddress;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Plans\Contracts\PlanContract;
use Domain\Plans\Dto\PlanPhase;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseTask;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A plan as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class PlanResource extends JournalResource implements ActionNotice, CreatedAddress, CreatedNotice, PlanContract
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $approvedByActorId
     * @param  Option<string>  $createdInInboxId
     * @param  string  $mainActorId
     * @param  int  $number
     * @param  string  $title
     * @param  Option<string>  $brief
     * @param  PlanStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<Collection<int, PhaseTaskResource>>  $phaseTasks
     * @param  Option<Collection<int, PhaseResource>>  $phases
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $approvedByActorId,
        public readonly Option $createdInInboxId,
        public readonly string $mainActorId,
        public readonly int $number,
        public readonly string $title,
        public readonly Option $brief,
        public readonly PlanStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(PhaseTask::class)]
        public readonly Option $phaseTasks,
        #[RelatedResourceOf(Phase::class)]
        public readonly Option $phases,
    ) {}

    /**
     * The notice that says where the plan now stands.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('plans.resource.action_notice', [
            'number' => $this->number,
            'label' => $this->status->label(),
        ]);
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
        return $this->address();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return route('plans.show', $this->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function taskIds(): array
    {
        return array_merge(
            ...array_map(static fn (PlanPhase $phase): array => $phase->taskIds, $this->phasesInOrder()),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function phasesInOrder(): array
    {
        return $this->phases
            ->getOrThrow(RelationNotSelected::named('phases'))
            ->map(self::phaseOf(...))
            ->values()
            ->all();
    }

    /**
     * The phase as other domains get it.
     */
    private static function phaseOf(PhaseResource $phase): PlanPhase
    {
        $taskIds = $phase->phaseTasksInOrder->pluck('taskId')->values()->all();

        return new PlanPhase($phase->id, $phase->title, $phase->goal, $phase->position, $taskIds);
    }
}
