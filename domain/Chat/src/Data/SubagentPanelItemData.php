<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Enums\Icon;
use App\Http\Data\PanelItemData;
use Domain\Chat\Support\SubagentFacts;
use Domain\Chat\Support\WorkingTime;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Http\Menus\SubagentMenu;

/**
 * A subagent as an item of the Subagents tab beside a chat.
 */
final class SubagentPanelItemData extends PanelItemData
{
    /**
     * The subagent in the group of its status, by its name: with how long it works while it runs, and when it
     * last changed otherwise, and always what it runs on. It opens at the address.
     */
    public static function ofSubagent(
        AgentContract $agent,
        SubagentProgress $progress,
        string $driver,
        string $href,
    ): PanelItemData {
        $status = $progress->status;

        return self::of($agent->id, $agent->name, Icon::Agents, $href)
            ->withIconStatus($status->iconStatus(), $progress->label())
            ->inGroup($status->group())
            ->withLine($progress->label())
            ->withContextMenu(SubagentMenu::reference($agent->id))
            ->withNote(self::noteOf($progress))
            ->withFacts(SubagentFacts::withPlace($agent, $driver));
    }

    /**
     * How long a running subagent works, or when another last changed.
     */
    private static function noteOf(SubagentProgress $progress): string
    {
        if ($progress->isRunning()) {
            return WorkingTime::of($progress->minutes());
        }

        return $progress->changedAt->ago();
    }
}
