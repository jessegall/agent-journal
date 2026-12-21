<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Enums\Icon;
use App\Http\Data\PanelItemData;
use Domain\Chat\Support\AgentPlaceBadge;
use Domain\Chat\Support\SubagentToolLabel;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\SubagentProgress;

/**
 * A subagent as an item of the Subagents tab beside a chat.
 */
final class SubagentPanelItemData extends PanelItemData
{
    /**
     * The subagent in the group of its status, by the title of its work: with what it does now and for how long while it
     * runs, and when it last changed otherwise. It opens at the address.
     */
    public static function ofSubagent(AgentContract $agent, SubagentProgress $progress, string $href): PanelItemData
    {
        $status = $progress->status;
        $label = $progress->title->getOrElse($agent->familyLabel);

        $item = self::of($agent->id, $label, Icon::Agents, $href)
            ->withIconStatus($status->iconStatus(), $status->label())
            ->inGroup($status->group())
            ->withNote(self::noteOf($progress))
            ->withBadge(AgentPlaceBadge::of($agent));

        if ($progress->isFinished()) {
            return $item;
        }

        return $item->withLine(self::lineOf($agent, $progress));
    }

    /**
     * How long a running subagent works, or when another last changed.
     */
    private static function noteOf(SubagentProgress $progress): string
    {
        if ($progress->isRunning()) {
            return trans_choice('chat.pages.subagents.minutes', $progress->minutes());
        }

        return $progress->changedAt->ago();
    }

    /**
     * What a running subagent does now; for any other, and for one that used no tool yet, its name, or its model when it
     * goes by its name already.
     */
    private static function lineOf(AgentContract $agent, SubagentProgress $progress): string
    {
        $name = $progress->title->isDefined() ? $agent->familyLabel : $agent->model->label();

        if (! $progress->isRunning()) {
            return $name;
        }

        return $progress->newestTool->map(SubagentToolLabel::of(...))->getOrElse($name);
    }
}
