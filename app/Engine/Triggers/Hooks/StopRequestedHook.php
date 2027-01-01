<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Hooks;

use App\Engine\States\Enums\HookType;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\Trigger;
use App\Engine\Triggers\Data\OccurrenceConditionData;
use App\Enums\Icon;

/**
 * An agent is about to end its turn.
 */
#[TriggeredOn(
    'stop.requested',
    HookType::StopRequested,
    'core.triggers.happenings.stop.requested',
    Icon::Agents,
    OccurrenceConditionData::class,
    'core.triggers.groups.other',
)]
final readonly class StopRequestedHook implements Trigger {}
