<?php

declare(strict_types=1);

namespace App\Engine\Triggers;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Enums\HookType;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\BeforeTool;
use App\Engine\Triggers\Data\BeforeFileWriteConditionData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Enums\Icon;
use Override;

/**
 * A file with one of some endings is about to be written.
 */
#[TriggeredOn(
    BeforeFileWriteConditionData::KEY,
    HookType::ToolRequested,
    'core.triggers.before_file',
    Icon::File,
    BeforeFileWriteConditionData::class,
    'core.triggers.groups.work',
)]
final readonly class BeforeFileWrite implements BeforeTool
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(TriggerConditionData $condition, string $reason): array
    {
        if (! $condition instanceof BeforeFileWriteConditionData) {
            return [];
        }

        $endings = $condition->dotted();

        if ($endings === []) {
            return [];
        }

        $writing = ToolConditionData::ofTypes(ToolType::Write)->writingEndings($endings);

        return [ToolRuleData::deny($writing, $reason)];
    }
}
