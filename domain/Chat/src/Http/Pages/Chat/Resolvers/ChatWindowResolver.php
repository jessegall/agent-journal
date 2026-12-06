<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Accounts\Models\Account;
use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Http\Pages\PageDataResolver;
use App\Inboxes\Models\InboxMember;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\States\Exceptions\StackTargetRefused;
use Domain\Chat\Data\ChatData;
use Domain\Chat\Dtos\Support\ChatAgent;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Support\AgentList;
use Domain\Chat\Http\Support\ChatWindowReader;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\ChatCatalogue;
use Domain\Chat\Support\Exceptions\PrivateRecordMissing;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * Reads the chat controls and the single conversation selected by this visit.
 *
 * @extends PageDataResolver<ChatData>
 */
#[Scoped]
final class ChatWindowResolver extends PageDataResolver
{
    public function __construct(
        private readonly ChatRequest $request,
        private readonly ChatAgentReader $agents,
        private readonly ChatWindowReader $pages,
        private readonly ChatCatalogue $chats,
        private readonly AgentList $listing,
    ) {}

    protected function resolveValue(): ChatData
    {
        $chats = $this->chats->joined()->limit(InboxMember::ATTACHED_LIMIT)->get();
        $selectedAgents = [];
        $selectedInboxId = Optional::create();
        $selectedAgentId = Optional::create();
        $conversation = Optional::create();

        foreach ($this->request->chosenInbox() as $inboxId) {
            $inbox = $this->chats->attached($inboxId);
            $members = InboxMemberResolver::attachedTo([$inbox->id], Agent::class)->resolve();
            $agent = $this->soleAgentOf($members);
            $selectedAgents = $this->listing->selected(array_map(fn (ActorReference $member) => $member->id, $members));
            $selectedInboxId = $inbox->id;
            $selectedAgentId = $this->agentIdOf($agent);
            $conversation = $this->pages->pageFor($agent, $inbox);
        }

        return ChatData::from([
            'selectedAgents' => $selectedAgents,
            'selectedInboxId' => $selectedInboxId,
            'selectedAgentId' => $selectedAgentId,
            'conversation' => $conversation,
            'chats' => $this->pages->summariesOf($chats),
            'canCreateChats' => $this->chats->canCreate(),
            'addAccountAddress' => $this->addAccountAddress(),
        ]);
    }

    /**
     * The Accounts page's address while no account exists, so the page offers it in place of the conversation.
     */
    private function addAccountAddress(): string|Optional
    {
        if (AccountResolver::hasAny()->resolve()) {
            return Optional::create();
        }

        return route('accounts.new', [], false);
    }

    /**
     * @param  list<ActorReference>  $members
     */
    private function soleAgentOf(array $members): ChatAgent|null
    {
        if (count($members) !== 1) {
            return null;
        }

        return $this->visibleOrPrivate($members[0]->id);
    }

    private function agentIdOf(ChatAgent|null $agent): string|Optional
    {
        if ($agent === null) {
            return Optional::create();
        }

        return $agent->agentId;
    }

    /**
     * The chosen agent when the reader sees it; one it may not see answers as a missing record does, with no title.
     *
     * @throws PrivateRecordMissing
     */
    private function visibleOrPrivate(string $agentId): ChatAgent
    {
        try {
            return $this->agents->visibleAgent($agentId);
        } catch (StackTargetRefused $refused) {
            throw PrivateRecordMissing::forReader($refused);
        }
    }
}
