<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Agents\Models\Agent;
use App\Http\Pages\PageDataResolver;
use App\Resolvers\Inboxes\InboxMemberResolver;
use Domain\Chat\Data\SubagentsData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Support\AgentSubagentReader;
use Domain\Chat\Support\ChatCatalogue;
use Illuminate\Container\Attributes\Scoped;

/**
 * The subagents of the one agent the open chat is with, for the chat bar's Subagents button; none for a chat of several
 * agents or of none.
 *
 * @extends PageDataResolver<SubagentsData>
 */
#[Scoped]
final class ChatSubagentsResolver extends PageDataResolver
{
    public function __construct(
        private readonly ChatRequest $request,
        private readonly ChatCatalogue $chats,
        private readonly AgentSubagentReader $subagents,
    ) {}

    protected function resolveValue(): SubagentsData
    {
        return $this->request->chosenInbox()->map($this->subagentsInChat(...))->getOrCall($this->noSubagents(...));
    }

    private function subagentsInChat(string $inboxId): SubagentsData
    {
        $inbox = $this->chats->attached($inboxId);
        $agents = InboxMemberResolver::attachedTo([$inbox->id], Agent::class)->resolve();

        if (count($agents) !== 1) {
            return $this->noSubagents();
        }

        return $this->subagents->of($agents[0]->id);
    }

    private function noSubagents(): SubagentsData
    {
        return SubagentsData::from(['children' => []]);
    }
}
