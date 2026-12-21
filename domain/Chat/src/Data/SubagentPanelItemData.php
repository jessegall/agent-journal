<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Enums\Icon;
use App\Http\Data\PanelItemData;
use Domain\Chat\Support\AgentPlaceBadge;
use Domain\Chat\Support\WorkingTime;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\SubagentProgress;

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
            ->withIconStatus($status->iconStatus(), $status->label())
            ->inGroup($status->group())
            ->withNote(self::noteOf($progress))
            ->withFacts(self::factsOf($agent, $driver))
            ->withBadge(AgentPlaceBadge::of($agent));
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

    /**
     * What the subagent runs on: its driver, its model and how hard that thinks, with what it is there for.
     */
    private static function factsOf(AgentContract $agent, string $driver): string
    {
        return implode(' · ', [$driver, $agent->model->label(), $agent->effort->label(), ...$agent->role]);
    }
}
