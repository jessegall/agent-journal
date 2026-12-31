<?php

declare(strict_types=1);

namespace Domain\Plans\Triggers;

use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\Trigger;
use App\Engine\Triggers\Data\OccurrenceConditionData;
use App\Enums\Icon;
use Domain\Plans\Events\PlanCompleted;

/**
 * A plan is completed.
 */
#[TriggeredOn(
    'plans.completed',
    PlanCompleted::class,
    'plans.triggers.happenings.completed',
    Icon::Todos,
    OccurrenceConditionData::class,
    'core.triggers.groups.other',
)]
final readonly class PlanFinished implements Trigger {}
