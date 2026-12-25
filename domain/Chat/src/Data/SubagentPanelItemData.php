<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Drivers\Data\DriverMarkData;
use App\Enums\Icon;
use App\Http\Data\PanelItemData;
use App\Http\Data\PanelItemMarkData;
use Domain\Chat\Support\CurrentToolWords;
use Domain\Chat\Support\SubagentFactWriter;
use Domain\Chat\Support\WorkingTime;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\Http\Menus\SubagentMenu;

/**
 * A subagent as an item of the Subagents tab beside a chat.
 */
final class SubagentPanelItemData extends PanelItemData
{
    /**
     * The subagent in the group of its status, by its name and its role: led by the mark of its driver, with what it
     * does now or how it ended, since when, and always what it runs on. It opens at the address.
     */
    public static function ofSubagent(
        AgentContract $agent,
        SubagentProgress $progress,
        DriverMarkData $driver,
        string $href,
    ): PanelItemData {
        $item = self::of($agent->id, $agent->name, Icon::Agents, $href)
            ->withIconStatus($progress->iconStatus(), $progress->label())
            ->withMark(self::markOf($progress, $driver))
            ->withAside($agent->role)
            ->inGroup($progress->status->group())
            ->withLine(self::lineOf($progress))
            ->withContextMenu(SubagentMenu::reference($agent->id))
            ->withNoteLine(SubagentFactWriter::ofModel($agent));

        // One that is starting did not work yet, so it has no time to show.
        if ($progress->status->is(SubagentStatus::Starting)) {
            return $item;
        }

        $item = $item->withNote(self::noteOf($progress));

        if ($progress->status->isOver()) {
            return $item->sayingAgeOf($progress->changedAt);
        }

        return $item->countingMinutesSince($progress->startedAt);
    }

    /**
     * The mark of its driver, in a broken ring for work that did not begin yet or broke off.
     */
    private static function markOf(SubagentProgress $progress, DriverMarkData $driver): PanelItemMarkData
    {
        return PanelItemMarkData::from([
            'driver' => $driver,
            'isDashed' => $progress->status->isOneOf(SubagentStatus::Starting, SubagentStatus::Interrupted),
        ]);
    }

    /**
     * What a running subagent does now, that a user is needed, or the words for the status of another.
     */
    private static function lineOf(SubagentProgress $progress): string
    {
        if ($progress->waitsForUser()) {
            return __('chat.pages.subagents.needs_you');
        }

        if (! $progress->isRunning()) {
            return $progress->label();
        }

        return $progress->currentTool->map(CurrentToolWords::of(...))->getOrElse(__('chat.agent_bar.thinking_label'));
    }

    /**
     * How long ago a subagent that is over ended, or how long ago another began.
     */
    private static function noteOf(SubagentProgress $progress): string
    {
        if ($progress->status->isOver()) {
            return $progress->changedAt->ago();
        }

        return WorkingTime::of((int) $progress->startedAt->diffInMinutes());
    }
}
