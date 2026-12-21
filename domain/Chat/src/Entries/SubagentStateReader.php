<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Options\Option;
use Domain\Chat\Data\SubagentStateData;
use Domain\Chat\Support\WorkingTime;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Enums\SubagentStatus;

/**
 * Reads how subagents are doing now, in the words of a chat.
 */
final readonly class SubagentStateReader
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * The state of each of the subagents.
     *
     * @param  list<string>  $agentIds
     * @return list<SubagentStateData>
     */
    public function statesOf(array $agentIds): array
    {
        $states = [];

        foreach ($this->agents->subagentProgressOf($agentIds) as $agentId => $progress) {
            $since = Option::when($progress->isRunning(), $progress->startedAt->toIso8601String());

            $states[] = new SubagentStateData(
                $agentId,
                $progress->status,
                $this->labelOf($agentId, $progress),
                $progress->title,
                $since,
            );
        }

        return $states;
    }

    /**
     * What the subagent does, or how it ended.
     */
    private function labelOf(string $agentId, SubagentProgress $progress): string
    {
        return match ($progress->status) {
            SubagentStatus::Running => __('chat.subagent_message.working'),
            SubagentStatus::Waiting => __('chat.subagent_message.delivered'),
            SubagentStatus::Interrupted => __('chat.subagent_message.broken_off', [
                'time' => WorkingTime::of($progress->minutes()),
            ]),
            SubagentStatus::Finished => $this->finishOf($agentId, $progress),
        };
    }

    /**
     * After how long the subagent finished, and how many files it changed when it changed any.
     */
    private function finishOf(string $agentId, SubagentProgress $progress): string
    {
        $changes = $this->agents->subagentActivityOf($agentId)->fileChanges;
        $files = count(array_unique(array_column($changes, 'path')));
        $line = __('chat.subagent_message.finished', ['time' => WorkingTime::of($progress->minutes())]);

        if ($files === 0) {
            return $line;
        }

        return $line.' · '.trans_choice('chat.subagent_message.files', $files);
    }
}
