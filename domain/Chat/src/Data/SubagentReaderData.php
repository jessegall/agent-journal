<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Data\RecordReaderData;
use Domain\Chat\Support\AgentPlaceBadge;
use Domain\Chat\Support\SubagentToolLabel;
use Domain\Chat\Support\WorkingTime;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\SubagentProgress;

/**
 * A subagent as the panel beside its chat reads it.
 */
final class SubagentReaderData extends RecordReaderData
{
    /**
     * The subagent under the title of its work, with its status, its name and how long it worked, and what it does now,
     * its result or why it has none.
     */
    public static function ofSubagent(AgentContract $agent, SubagentProgress $progress): RecordReaderData
    {
        $reader = self::readerOf($agent, $progress);

        if ($progress->isInterrupted()) {
            $reason = new Some(__('chat.pages.subagents.interrupted_reason'));

            return $reader->withLeadingSectionWhenSet(__('chat.pages.subagents.interrupted_title'), $reason);
        }

        if ($progress->isRunning()) {
            $now = $progress->newestTool->map(SubagentToolLabel::of(...));

            return $reader->withLeadingSectionWhenSet(__('chat.pages.subagents.now.title'), $now);
        }

        return $reader;
    }

    /**
     * The subagent under the title of its work, with its status, its name, how long it worked and its result.
     */
    private static function readerOf(AgentContract $agent, SubagentProgress $progress): self
    {
        $status = $progress->status;
        $title = $progress->title->getOrElse($agent->familyLabel);

        return self::ofStatus($title, Icon::Agents, $status->iconStatus(), $agent->familyLabel)
            ->withState(ReaderStateData::of($status->label(), $status->tone()))
            ->withBadge(AgentPlaceBadge::of($agent))
            ->withFact(WorkingTime::of($progress->minutes()))
            ->withMarkdownBodyWhenSet($progress->result)
            ->withBodyTitle(__('chat.pages.subagents.result'));
    }
}
