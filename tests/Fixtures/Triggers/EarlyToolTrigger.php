<?php

declare(strict_types=1);

namespace Tests\Fixtures\Triggers;

use App\Engine\States\Enums\HookType;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\BeforeTool;
use App\Engine\Triggers\Data\MessageWordConditionData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Enums\Icon;
use Override;

/**
 * Claims to hold a tool back and listens to the start of a session.
 */
#[TriggeredOn('fixture.early', HookType::SessionStarted, 'core.triggers.before_tool', Icon::Command, MessageWordConditionData::class)]
final readonly class EarlyToolTrigger implements BeforeTool
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(TriggerConditionData $condition, string $reason): array
    {
        return [];
    }
}
