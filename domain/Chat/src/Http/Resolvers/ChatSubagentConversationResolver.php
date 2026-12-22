<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\SubagentMessageFilters;
use Override;

/**
 * The conversation cards about this subagent that are visible in its chat.
 *
 * @implements PageResolver<list<ChatEntryData>>
 */
final readonly class ChatSubagentConversationResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $chat,
        private ChatSubagentRequest $subagent,
        private AgentsApi $agents,
        private CurrentActor $current,
        private ChatEntryReader $entries,
    ) {}

    /**
     * The message cards in the same order and form as the main chat.
     *
     * @return list<ChatEntryData>
     */
    #[Override]
    public function resolve(): array
    {
        $inbox = $this->chat->record();
        $agent = $this->subagent->record();
        $messages = $this->agents->findSubagentMessages(SubagentMessageFilters::withSubagent($agent->id));
        $ids = array_keys($messages);

        if ($ids === []) {
            return [];
        }

        $marks = ChatMark::query()->readableBy($this->current->actor(), $inbox)->subagentMessages($ids)->get();
        $page = new ChatEntryPage($marks, new None(), false);

        return $this->entries->listOf($inbox, $page)->items;
    }
}
