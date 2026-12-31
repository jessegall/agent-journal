<?php

declare(strict_types=1);

namespace App\Engine\Triggers;

use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Enums\HookType;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\BeforeTool;
use App\Engine\Triggers\Data\BeforeJournalToolConditionData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Enums\Icon;
use Override;

/**
 * A tool of the journal is about to run.
 */
#[TriggeredOn(
    BeforeJournalToolConditionData::KEY,
    HookType::ToolRequested,
    'core.triggers.before_tool',
    Icon::Journal,
    BeforeJournalToolConditionData::class,
    'core.triggers.groups.work',
)]
final readonly class BeforeJournalTool implements BeforeTool
{
    /**
     * The tools that answer or open what has to be read, which nothing holds back.
     */
    private const array FREE_TOOLS = ['search', 'messages_create', 'message_reactions_add', 'processes_await'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(TriggerConditionData $condition, string $reason): array
    {
        if (! $condition instanceof BeforeJournalToolConditionData || self::isFree($condition->tool)) {
            return [];
        }

        return ToolRuleData::denyJournalTools([$condition->tool], $reason);
    }

    /**
     * Whether the tool only reads, searches or answers.
     */
    public static function isFree(string $tool): bool
    {
        return in_array($tool, self::FREE_TOOLS, true) || in_array($tool, ReadingJournalTools::NAMES, true);
    }
}
