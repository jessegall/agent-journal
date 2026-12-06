<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Accounts\Models\Account;
use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Http\Pages\Resolver;
use App\Inboxes\Models\InboxMember;
use App\States\Exceptions\StackTargetRefused;
use App\Support\Exceptions\PrivateRecordMissing;
use Domain\Chat\Data\ChatData;
use Domain\Chat\Dtos\Support\ChatAgent;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Support\AgentList;
use Domain\Chat\Http\Support\ChatWindowReader;
use Domain\Chat\Support\ChatAgents;
use Domain\Chat\Support\ChatCatalogue;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * Reads the chat controls and the single conversation selected by this visit.
 *
 * @extends Resolver<ChatData>
 */
#[Scoped]
final class ChatWindowResolver extends Resolver
{
    public function __construct(
        private readonly ChatRequest $request,
        private readonly ChatAgents $agents,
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
            $members = InboxMember::resolveAttachedTo([$inbox->id], Agent::class);
            $agent = count($members) === 1 ? $this->visibleOrPrivate($members[0]->id) : null;
            $selectedAgents = $this->listing->selected(array_map(fn (ActorReference $member) => $member->id, $members));
            $selectedInboxId = $inbox->id;
            $selectedAgentId = $agent->agentId ?? Optional::create();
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
        if (Account::hasAny()) {
            return Optional::create();
        }

        return route('accounts.new', [], false);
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
