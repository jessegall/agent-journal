<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Hooks;

use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\Trigger;
use App\Engine\Triggers\Data\OccurrenceConditionData;
use App\Enums\Icon;
use App\Engine\States\Enums\HookType;

/**
 * A native agent stops.
 */
#[TriggeredOn(
    'native.stopped',
    HookType::NativeStopped,
    'core.triggers.happenings.native.stopped',
    Icon::Agents,
    OccurrenceConditionData::class,
    'core.triggers.groups.other',
)]
final readonly class NativeStoppedHook implements Trigger {}
