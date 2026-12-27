<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Drivers\Data\DriverMarkData;
use App\Enums\Icon;
use App\Http\Data\PanelItemData;
use App\Http\Data\PanelItemMarkData;
use Domain\Chat\Support\CurrentToolWords;
use Domain\Chat\Support\StartedAgentFactWriter;
use Domain\Chat\Support\WorkingTime;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Enums\WorkStatus;
use Domain\Core\Agents\Http\Menus\StartedAgentMenu;

/**
 * A child agent as an item of the Child agents tab beside a chat.
 */
final class StartedAgentPanelItemData extends PanelItemData
{
    /**
     * The child agent in the group of its status, by its name and its role: led by the mark of its driver, with what it
     * does now or how it ended, since when, and always what it runs on. It opens at the address.
     */
    public static function ofChild(
        AgentContract $agent,
        WorkProgress $progress,
        DriverMarkData $driver,
        string $href,
    ): PanelItemData {
        $item = self::of($agent->id, $agent->name, Icon::Agents, $href)
            ->withIconStatus($progress->iconStatus(), $progress->label())
            ->withMark(self::markOf($progress, $driver))
            ->withAside($agent->role)
            ->inGroup($progress->status->group())
            ->endedWhen($progress->status->isOver())
            ->withLine(self::lineOf($progress))
            ->withContextMenu(StartedAgentMenu::reference($agent->id))
            ->withNoteLine(StartedAgentFactWriter::ofModel($agent));

        // One that is starting did not work yet, so it has no time to show.
        if ($progress->status->is(WorkStatus::Starting)) {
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
    private static function markOf(WorkProgress $progress, DriverMarkData $driver): PanelItemMarkData
    {
        return PanelItemMarkData::from([
            'driver' => $driver,
            'isDashed' => $progress->status->isOneOf(WorkStatus::Starting, WorkStatus::Interrupted),
        ]);
    }

    /**
     * What a running child agent does now, that a user is needed, or the words for the status of another.
     */
    private static function lineOf(WorkProgress $progress): string
    {
        if ($progress->waitsForUser()) {
            return __('chat.pages.started_agents.needs_you');
        }

        if (! $progress->isRunning()) {
            return $progress->label();
        }

        return $progress->currentTool->map(CurrentToolWords::of(...))->getOrElse(__('chat.agent_bar.thinking_label'));
    }

    /**
     * How long ago a child agent that is over ended, or how long ago another began.
     */
    private static function noteOf(WorkProgress $progress): string
    {
        if ($progress->status->isOver()) {
            return $progress->changedAt->ago();
        }

        return WorkingTime::of((int) $progress->startedAt->diffInMinutes());
    }
}
