<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Http\Pages\PageDataResolver;
use Domain\Chat\Data\SubagentsData;
use Domain\Chat\Dtos\Support\AttachedChatSelection;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Support\AgentSubagentReader;
use Domain\Chat\Http\Support\AttachedChatResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The subagents of the one agent the open chat is with, for the chat bar's Subagents button; none for a chat of several
 * agents or of none.
 *
 * @extends PageDataResolver<SubagentsData>
 */
#[Scoped]
final class ChatSubagentsDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ChatRequest $request,
        private readonly CurrentActor $actors,
        private readonly AgentSubagentReader $subagents,
    ) {}

    protected function resolveValue(): SubagentsData
    {
        return $this->request->selectedInbox()->map($this->subagentsInChat(...))->getOrCall($this->noSubagents(...));
    }

    private function subagentsInChat(string $inboxId): SubagentsData
    {
        $selection = new AttachedChatSelection($this->actors->actor(), $inboxId);
        $chat = AttachedChatResolver::of($selection)->resolve();
        $agents = $chat->activeActorsOfType(Agent::class);

        if ($this->hasNoSingleAgent($agents)) {
            return $this->noSubagents();
        }

        return $this->subagents->of($agents[0]->id);
    }

    private function noSubagents(): SubagentsData
    {
        return SubagentsData::from(['children' => []]);
    }

    /**
     * @param  array<array-key, mixed>  $agents
     */
    private function hasNoSingleAgent(array $agents): bool
    {
        return count($agents) !== 1;
    }
}
