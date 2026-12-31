<?php

declare(strict_types=1);

namespace Domain\Delegation\Triggers;

use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Enums\HookType;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\BeforeTool;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Enums\Icon;
use Domain\Delegation\Data\BeforeDispatchConditionData;
use Override;

/**
 * Work is about to be started with another agent.
 */
#[TriggeredOn(
    BeforeDispatchConditionData::KEY,
    HookType::ToolRequested,
    'delegation.triggers.before_dispatch',
    Icon::Agents,
    BeforeDispatchConditionData::class,
    'core.triggers.groups.work',
)]
final readonly class BeforeDispatch implements BeforeTool
{
    public function __construct(private DispatchTools $tools) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(TriggerConditionData $condition, string $reason): array
    {
        if (! $condition instanceof BeforeDispatchConditionData) {
            return [];
        }

        $held = $condition->tool->map(static fn (string $tool): array => [$tool])->getOrCall($this->tools->names(...));

        return ToolRuleData::denyJournalTools(array_values(array_intersect($held, $this->tools->names())), $reason);
    }
}
