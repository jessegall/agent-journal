<?php

declare(strict_types=1);

namespace Domain\Tasks\Triggers;

use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\Trigger;
use App\Engine\Triggers\Data\OccurrenceConditionData;
use App\Enums\Icon;
use Domain\Tasks\Events\TaskCreated;

/**
 * A task is made.
 */
#[TriggeredOn(
    'tasks.created',
    TaskCreated::class,
    'tasks.triggers.happenings.created',
    Icon::Todos,
    OccurrenceConditionData::class,
    'core.triggers.groups.other',
)]
final readonly class TaskMade implements Trigger {}
