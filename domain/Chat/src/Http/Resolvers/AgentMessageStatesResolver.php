<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\AgentMessageStateData;
use Domain\Chat\Entries\AgentMessageStateReader;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\ChatMark;
use Override;

/**
 * Reads what the agents do that the agent of the chat wrote with last.
 */
final readonly class AgentMessageStatesResolver implements PageResolver
{
    /**
     * How many of the last boxes in the chat say what their agents do.
     */
    private const int BOXES_READ = 20;

    public function __construct(private ChatRequest $request, private AgentMessageStateReader $states) {}

    /**
     * {@inheritDoc}
     *
     * @return list<AgentMessageStateData>
     */
    #[Override]
    public function resolve(): array
    {
        $inboxIds = ChatMark::query()
            ->inInbox($this->request->recordId())
            ->messageBoxes()
            ->latest('id')
            ->limit(self::BOXES_READ)
            ->pluck('subject')
            ->unique();

        return $inboxIds->flatMap(fn (string $inboxId): array => [...$this->states->stateOf($inboxId)])->values()->all();
    }
}
