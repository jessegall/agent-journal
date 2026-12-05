<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Agents\Models\Agent;
use App\Http\Pages\Resolver;
use App\Inboxes\Models\InboxMember;
use Domain\Chat\Data\SubagentsData;
use Domain\Chat\Http\Requests\ConversationRequest;
use Domain\Chat\Http\Support\AgentSubagents;
use Domain\Chat\Support\ChatCatalogue;

/**
 * The subagents of the one agent the open chat is with, for the chat bar's Subagents button; none for a chat of several
 * agents or of none.
 *
 * @extends Resolver<SubagentsData>
 */
final class ChatSubagentsResolver extends Resolver
{
    public function __construct(
        private readonly ConversationRequest $request,
        private readonly ChatCatalogue $chats,
        private readonly AgentSubagents $subagents,
    ) {}

    public function resolve(): SubagentsData
    {
        return $this->request->chosenInbox()->map($this->subagentsInChat(...))->getOrCall($this->noSubagents(...));
    }

    private function subagentsInChat(string $inboxId): SubagentsData
    {
        $inbox = $this->chats->attached($inboxId);
        $agents = InboxMember::resolveAttachedTo([$inbox->id], Agent::class);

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
