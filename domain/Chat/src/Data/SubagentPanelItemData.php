<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Options\Option;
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
     * runs, and when it last changed otherwise, and always what it runs on. It opens at the address.
     */
    public static function ofSubagent(
        AgentContract $agent,
        SubagentProgress $progress,
        string $driver,
        string $href,
    ): PanelItemData {
        $status = $progress->status;
        $label = $progress->title->getOrElse($agent->familyLabel);

        $item = self::of($agent->id, $label, Icon::Agents, $href)
            ->withIconStatus($status->iconStatus(), $status->label())
            ->inGroup($status->group())
            ->withNote(self::noteOf($progress))
            ->withFacts(self::factsOf($agent, $driver))
            ->withBadge(AgentPlaceBadge::of($agent));

        if ($progress->isFinished()) {
            return $item;
        }

        return self::lineOf($agent, $progress)->map($item->withLine(...))->getOrElse($item);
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
     * What the subagent runs on: its driver, its model and how hard that thinks.
     */
    private static function factsOf(AgentContract $agent, string $driver): string
    {
        return __('chat.pages.subagents.facts', [
            'driver' => $driver,
            'model' => $agent->model->label(),
            'effort' => $agent->effort->label(),
        ]);
    }

    /**
     * What a running subagent does now; for any other, and for one that used no tool yet, its name when the item goes by
     * the title of its work.
     *
     * @param  AgentContract  $agent
     * @param  SubagentProgress  $progress
     * @return Option<string>
     */
    private static function lineOf(AgentContract $agent, SubagentProgress $progress): Option
    {
        $name = $progress->title->map(static fn (): string => $agent->familyLabel);

        if (! $progress->isRunning()) {
            return $name;
        }

        return $progress->newestTool->map(SubagentToolLabel::of(...))->orElse($name);
    }
}
