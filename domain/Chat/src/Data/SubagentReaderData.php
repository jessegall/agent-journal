<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderStateData;
use App\Http\Data\RecordReaderData;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Support\WorkingTime;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Models\Agent;

/**
 * A subagent as the panel beside its chat reads it.
 */
final class SubagentReaderData extends RecordReaderData
{
    /**
     * The subagent under its name, with its status, how long it worked, what it runs on, its role and who started it, and
     * the way to its own page in its menu.
     *
     * @param  AgentContract  $agent
     * @param  SubagentProgress  $progress
     * @param  Option<string>  $origin  who started it; none once that was deleted
     * @param  string  $runsOn
     * @return RecordReaderData
     */
    public static function ofSubagent(
        AgentContract $agent,
        SubagentProgress $progress,
        Option $origin,
        string $runsOn,
    ): RecordReaderData {
        $status = $progress->status;
        $record = RecordReference::to(Agent::class, $agent->id);
        $meta = __('chat.pages.subagents.numbered', ['number' => $agent->number]);

        $reader = self::ofStatus($agent->name, Icon::Agents, $status->iconStatus(), $meta)
            ->withContextMenu(RecordMenu::referenceTo($record), self::menuOf($agent, $record))
            ->withState(ReaderStateData::of($status->label(), $status->tone()))
            ->withFact(WorkingTime::of($progress->minutes()))
            ->withFact($runsOn);

        return $origin->map($reader->withFact(...))->getOrElse($reader);
    }

    /**
     * The menu that opens its own page.
     */
    private static function menuOf(AgentContract $agent, RecordReference $record): MenuData
    {
        $open = PageActionData::visit(__('chat.pages.subagents.open_agent'), route('agents.show', $agent->id));

        return MenuData::forSubject(RecordMenu::KEY, $record->toText(), [
            MenuGroupData::ofActions('related', [$open]),
        ]);
    }
}
