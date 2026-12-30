<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingViewer;
use App\Engine\Records\RecordReference;
use App\Engine\Records\WaitingQuerySource;
use App\Enums\Icon;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanEvent;
use Domain\Plans\Models\Plan;
use Override;

/**
 * The plans that wait for approval, for the user whose agents wrote them. Such a plan cannot change until it is decided,
 * so its last change says since when it waits.
 *
 * @extends WaitingQuerySource<Plan>
 */
#[ForRecord(Plan::class)]
#[ReloadSignal(PlanEvent::class)]
final readonly class WaitingPlanSource extends WaitingQuerySource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function waiting(): ModelQuery
    {
        return Plan::query()->withStatuses(PlanStatus::AwaitingApproval);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function answerableBy(WaitingViewer $viewer, ModelQuery $waiting): ModelQuery
    {
        return $waiting->forActorIds($viewer->actorIds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function askedBy(ModelQuery $waiting, array $actorIds): ModelQuery
    {
        return $waiting->forActorIds($actorIds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function entryOf(RootModel $record): WaitingRecord
    {
        return new WaitingRecord(
            RecordReference::of($record),
            $record->title,
            Icon::Flag,
            $record->address(),
            $record->updated_at,
            new None(),
            new Some($record->actor_id),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sinceColumn(): string
    {
        return 'updated_at';
    }
}
