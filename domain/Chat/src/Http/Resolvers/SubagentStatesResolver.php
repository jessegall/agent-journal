<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\SubagentStateData;
use Domain\Chat\Entries\SubagentStateReader;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\SubagentMessageContent;
use Override;

/**
 * Reads how the subagents are doing that the agent of the chat wrote with last.
 */
final readonly class SubagentStatesResolver implements PageResolver
{
    /**
     * How many of the last marks in the chat are looked through for subagents.
     */
    private const int MARKS_READ = 40;

    public function __construct(
        private ChatRequest $request,
        private AgentsApi $agents,
        private SubagentStateReader $states,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return list<SubagentStateData>
     */
    #[Override]
    public function resolve(): array
    {
        $ids = ChatMark::query()
            ->inInbox($this->request->recordId())
            ->subagentMessages()
            ->latest('id')
            ->limit(self::MARKS_READ)
            ->pluck('subject')
            ->all();

        $contents = $this->agents->subagentMessagesOf($ids);
        $agentIds = array_map(static fn (SubagentMessageContent $content): string => $content->agentId, $contents);

        return $this->states->statesOf(array_values(array_unique($agentIds)));
    }
}
