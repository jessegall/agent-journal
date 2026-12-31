<?php

declare(strict_types=1);

namespace Domain\Tasks\Triggers;

use App\Engine\Bus\Data\EventRouteData;
use App\Engine\Records\RecordReference;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\RoutedTrigger;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Enums\Icon;
use Domain\Tasks\Data\LinkedTaskCompletedConditionData;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Support\TaskEndedSource;
use Override;

/**
 * A task completed in a chat linked to it.
 */
#[TriggeredOn(
    LinkedTaskCompletedConditionData::KEY,
    TaskEnded::class,
    'tasks.automation.completed',
    Icon::Todos,
    LinkedTaskCompletedConditionData::class,
    'core.triggers.groups.yours',
)]
final readonly class LinkedTaskCompleted implements RoutedTrigger
{
    public function __construct(private TaskEndedSource $source) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function matchesRoute(EventRouteData $route, TriggerConditionData $condition): bool
    {
        return $condition instanceof LinkedTaskCompletedConditionData
            && $route->subject->filter($condition->accepts(...))->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reaches(RecordReference $place, RecordReference $subject): bool
    {
        return $this->source->reaches($place, $subject);
    }
}
