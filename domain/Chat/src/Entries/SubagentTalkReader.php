<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use Domain\Chat\Dto\SubagentTalk;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\SubagentMessageContent;
use Illuminate\Support\Collection;

/**
 * Reads what the marks of a chat show of its agent and the subagents.
 */
final readonly class SubagentTalkReader
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * What was written, by the id of its mark; one whose message or subagent is gone is left out.
     *
     * @param  Collection<int, ChatMark>  $marks
     * @return array<string, SubagentTalk>
     */
    public function talksOf(Collection $marks): array
    {
        $shown = $marks->filter(static fn (ChatMark $mark): bool => $mark->isSubagentMessage());

        if ($shown->isEmpty()) {
            return [];
        }

        $contents = $this->agents->subagentMessagesOf($shown->pluck('subject')->values()->all());
        $agentIds = array_map(static fn (SubagentMessageContent $content): string => $content->agentId, $contents);
        $filters = AgentFilters::all()->only(array_values(array_unique($agentIds)));
        $subagents = $this->agents->findMany($filters)->keyBy('id');
        $talks = [];

        foreach ($shown as $mark) {
            $content = $contents[$mark->subject] ?? null;

            if ($content !== null && $subagents->has($content->agentId)) {
                $talks[$mark->id] = new SubagentTalk($content, $subagents[$content->agentId]);
            }
        }

        return $talks;
    }
}
