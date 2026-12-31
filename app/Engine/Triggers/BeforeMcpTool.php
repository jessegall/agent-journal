<?php

declare(strict_types=1);

namespace App\Engine\Triggers;

use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Enums\HookType;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\BeforeTool;
use App\Engine\Triggers\Data\BeforeMcpToolConditionData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Enums\Icon;
use Override;

/**
 * A tool of an outside MCP server is about to run, on a driver that names its server.
 */
#[TriggeredOn(
    BeforeMcpToolConditionData::KEY,
    HookType::ToolRequested,
    'core.triggers.before_mcp_tool',
    Icon::Command,
    BeforeMcpToolConditionData::class,
    'core.triggers.groups.work',
)]
final readonly class BeforeMcpTool implements BeforeTool
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(TriggerConditionData $condition, string $reason): array
    {
        if (! $condition instanceof BeforeMcpToolConditionData) {
            return [];
        }

        return [ToolRuleData::deny(ToolConditionData::ofDriverTools([$condition->hookName()]), $reason)];
    }
}
