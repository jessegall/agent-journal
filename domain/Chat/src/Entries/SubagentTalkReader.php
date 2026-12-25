<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Options\Option;
use Domain\Chat\Dto\SubagentTalk;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\SubagentMessageContent;
use Domain\Core\Agents\Enums\SubagentMessageType;
use Domain\Core\Agents\SubagentMessageContents;
use Domain\Core\Agents\SubagentMessageFilters;
use Illuminate\Support\Collection;

/**
 * Reads what the marks of a chat show of its agent and the subagents.
 */
final readonly class SubagentTalkReader
{
    public function __construct(
        private AgentsApi $agents,
        private SubagentStateReader $states,
        private SubagentMessageContents $contents,
    ) {}

    /**
     * What was written, by the id of its mark; one whose message or subagent is gone is left out, and so is an
     * end without a report, as the start of the subagent says how it ended.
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

        $messageIds = $shown->map(static fn (ChatMark $mark): string => $mark->subagentMessageId())->values()->all();
        $filters = SubagentMessageFilters::all()->only($messageIds);

        $contents = $this->agents->findSubagentMessages($filters, $this->contents)
            ->reject(static fn (SubagentMessageContent $content): bool => $content->type->is(SubagentMessageType::End))
            ->all();

        $agentIds = array_map(static fn (SubagentMessageContent $content): string => $content->agentId, $contents);
        $filters = AgentFilters::all()->only(array_values(array_unique($agentIds)));
        $subagents = $this->agents->findMany($filters)->keyBy('id');
        $states = $this->states->statesOf(self::startedIn($contents, $subagents));
        $talks = [];

        foreach ($shown as $mark) {
            $content = $contents[$mark->subagentMessageId()] ?? null;

            if ($content !== null && $subagents->has($content->agentId)) {
                $talks[$mark->id] = new SubagentTalk(
                    $content,
                    $subagents[$content->agentId],
                    Option::fromArraysValue($states, $content->agentId)
                        ->filter(static fn (): bool => $content->type->is(SubagentMessageType::Job)),
                );
            }
        }

        return $talks;
    }

    /**
     * The subagents whose job is among what was written.
     *
     * @param  array<string, SubagentMessageContent>  $contents
     * @param  Collection<string, AgentContract>  $subagents  by their id
     * @return Collection<int, AgentContract>
     */
    private static function startedIn(array $contents, Collection $subagents): Collection
    {
        $jobs = array_filter(
            $contents,
            static fn (SubagentMessageContent $content): bool => $content->type->is(SubagentMessageType::Job),
        );

        return $subagents->only(array_column($jobs, 'agentId'))->values();
    }
}
