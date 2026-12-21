<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use Domain\Chat\Data\SubagentStateData;
use Domain\Chat\Support\SubagentFacts;
use Domain\Chat\Support\SubagentToolLabel;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Enums\SubagentStatus;
use Illuminate\Support\Collection;

/**
 * Reads how the subagents of an agent are doing now, in the words the chat shows them with.
 */
final readonly class SubagentStateReader
{
    public function __construct(
        private AgentsApi $agents,
        private DriverRegistry $drivers,
        private DriverRunStore $runs,
    ) {}

    /**
     * The state of each of the subagents, by its id; an agent that is no subagent is left out.
     *
     * @param  Collection<int, AgentContract>  $subagents
     * @return array<string, SubagentStateData>
     */
    public function statesOf(Collection $subagents): array
    {
        $agentsById = $subagents->keyBy('id');
        $states = [];

        foreach ($this->agents->subagentProgressOf($agentsById->keys()->all()) as $agentId => $progress) {
            $states[$agentId] = $this->stateOf($agentsById[$agentId], $progress);
        }

        return $states;
    }

    /**
     * How the subagent is doing.
     */
    private function stateOf(AgentContract $agent, SubagentProgress $progress): SubagentStateData
    {
        $status = $this->hasStoppedWithoutWords($agent, $progress) ? SubagentStatus::Interrupted : $progress->status;

        return new SubagentStateData(
            $agent->id,
            $status,
            $this->labelOf($status, $progress),
            SubagentFacts::of($agent, $this->drivers->markOf($agent->driver)->label),
            $progress->title,
            Option::when($progress->isRunning(), $progress->startedAt->toIso8601String()),
        );
    }

    /**
     * Whether a subagent of the journal that is still ran since the newest message, so it is not about to start.
     */
    private function hasStoppedWithoutWords(AgentContract $agent, SubagentProgress $progress): bool
    {
        if ($progress->status->isNot(SubagentStatus::Waiting)) {
            return false;
        }

        return $this->runs
            ->newestRunOf($agent->actorId)
            ->filter(static fn (DriverRun $run): bool => $run->created_at->greaterThanOrEqualTo($progress->changedAt))
            ->isDefined();
    }

    /**
     * What a subagent at work does now; only that it works while that is a tool without words of its own.
     */
    private function workOf(SubagentProgress $progress): string
    {
        return $progress->newestTool
            ->filter(static fn (DriverRunHookCallResource $tool): bool => $tool->toolType->isNot(ToolType::Other))
            ->map(SubagentToolLabel::of(...))
            ->getOrElse(__('chat.subagent_message.working'));
    }

    /**
     * What the subagent does, or how it ended.
     */
    private function labelOf(SubagentStatus $status, SubagentProgress $progress): string
    {
        return match ($status) {
            SubagentStatus::Running => $this->workOf($progress),
            SubagentStatus::Waiting => __('chat.subagent_message.starting'),
            SubagentStatus::Interrupted => $progress->isInterrupted()
                ? trans_choice('chat.subagent_message.broken_off', $progress->minutes())
                : __('chat.subagent_message.stopped'),
            SubagentStatus::Finished => trans_choice('chat.subagent_message.finished', $progress->minutes()),
        };
    }
}
