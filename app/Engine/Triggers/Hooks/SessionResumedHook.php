<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Hooks;

use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\Trigger;
use App\Engine\Triggers\Data\OccurrenceConditionData;
use App\Enums\Icon;
use App\Engine\States\Enums\HookType;

/**
 * A session of an agent goes on.
 */
#[TriggeredOn(
    'session.resumed',
    HookType::SessionResumed,
    'core.triggers.happenings.session.resumed',
    Icon::Agents,
    OccurrenceConditionData::class,
    'core.triggers.groups.other',
)]
final readonly class SessionResumedHook implements Trigger {}
