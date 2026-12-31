<?php

declare(strict_types=1);

namespace App\Engine\Triggers;

use App\Engine\States\Data\RefusedCommandData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Enums\HookType;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\BeforeTool;
use App\Engine\Triggers\Data\BeforeCommandConditionData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Enums\Icon;
use Override;

/**
 * A command is about to run, written in a shell line or started as a process.
 */
#[TriggeredOn(
    BeforeCommandConditionData::KEY,
    HookType::ToolRequested,
    'core.triggers.before_command',
    Icon::Terminal,
    BeforeCommandConditionData::class,
    'core.triggers.groups.work',
)]
final readonly class BeforeCommand implements BeforeTool
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(TriggerConditionData $condition, string $reason): array
    {
        if (! $condition instanceof BeforeCommandConditionData) {
            return [];
        }

        $command = new RefusedCommandData(
            $condition->program,
            $condition->arguments,
            $reason,
            $condition->option,
            $condition->value,
        );

        return [ToolRuleData::refusedCommands([$command])];
    }
}
