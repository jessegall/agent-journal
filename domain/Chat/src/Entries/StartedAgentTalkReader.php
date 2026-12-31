<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Options\Option;
use Domain\Chat\Dto\StartedAgentTalk;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\WorkMessageContents;
use Domain\Core\Agents\Dto\WorkMessageContent;
use Domain\Core\Agents\Enums\WorkMessageType;
use Domain\Core\Agents\WorkMessageFilters;
use Illuminate\Support\Collection;

/**
 * Reads what the marks of a chat show of its agent and the child agents.
 */
final readonly class StartedAgentTalkReader
{
    public function __construct(
        private AgentsApi $agents,
        private StartedAgentStateReader $states,
        private WorkMessageContents $contents,
    ) {}

    /**
     * What was written, by the id of its mark; one whose message or child agent is gone is left out, and so is an end
     * without a report, as the start of the child agent says how it ended.
     *
     * @param  Collection<int, ChatMark>  $marks
     * @return array<string, StartedAgentTalk>
     */
    public function talksOf(Collection $marks): array
    {
        $shown = $marks->filter(static fn (ChatMark $mark): bool => $mark->isWorkMessage());

        if ($shown->isEmpty()) {
            return [];
        }

        $messageIds = $shown->map(static fn (ChatMark $mark): string => $mark->workMessageId())->values()->all();
        $filters = WorkMessageFilters::all()->only($messageIds);

        $contents = $this->agents->findWorkMessages($filters, $this->contents)
            ->reject(static fn (WorkMessageContent $content): bool => $content->type->is(WorkMessageType::End))
            ->all();

        $agentIds = array_map(static fn (WorkMessageContent $content): string => $content->agentId, $contents);
        $filters = AgentFilters::all()->only(array_values(array_unique($agentIds)));
        $children = $this->agents->findMany($filters)->keyBy('id');
        $states = $this->states->statesOf(self::startedIn($contents, $children));
        $talks = [];

        foreach ($shown as $mark) {
            $content = Option::fromArraysValue($contents, $mark->workMessageId());

            foreach ($content as $message) {
                if (! $children->has($message->agentId)) {
                    continue;
                }

                $state = Option::fromArraysValue($states, $message->agentId)
                    ->filter(static fn (): bool => $message->type->is(WorkMessageType::Job));

                $talks[$mark->id] = new StartedAgentTalk($message, $children[$message->agentId], $state);
            }
        }

        return $talks;
    }

    /**
     * The child agents whose job is among what was written.
     *
     * @param  array<string, WorkMessageContent>  $contents
     * @param  Collection<string, AgentContract>  $children  by their id
     * @return Collection<int, AgentContract>
     */
    private static function startedIn(array $contents, Collection $children): Collection
    {
        $jobs = array_filter(
            $contents,
            static fn (WorkMessageContent $content): bool => $content->type->is(WorkMessageType::Job),
        );

        return $children->only(array_column($jobs, 'agentId'))->values();
    }
}
