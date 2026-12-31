<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Data\RecordReaderData;
use Domain\Chat\Support\WorkingTime;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Http\Menus\StartedAgentMenu;

/**
 * A child agent as the panel beside its chat reads it.
 */
final class StartedAgentReaderData extends RecordReaderData
{
    /**
     * The child agent under its name, with its status, how long it worked, what it runs on, its role and who started
     * it, and the way to its own page in its menu.
     *
     * @param  AgentContract  $agent
     * @param  WorkProgress  $progress
     * @param  Option<string>  $origin  who started it; none once that was deleted
     * @param  string  $runsOn
     * @param  Option<string>  $awaitedHref  where the agent it waits for opens
     * @return RecordReaderData
     */
    public static function ofChild(
        AgentContract $agent,
        WorkProgress $progress,
        Option $origin,
        string $runsOn,
        Option $awaitedHref,
    ): RecordReaderData {
        $meta = __('chat.pages.started_agents.numbered', ['number' => $agent->number]);

        $reader = self::ofStatus($agent->name, Icon::Agents, $progress->iconStatus(), $meta)
            ->withMenuReference(StartedAgentMenu::reference($agent->id))
            ->withState(ReaderStateData::of($progress->label(), $progress->tone(), $awaitedHref))
            ->withFact(WorkingTime::of($progress->minutes()))
            ->withFact($runsOn);

        return $origin->map($reader->withFact(...))->getOrElse($reader);
    }
}
