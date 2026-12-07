<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Access\Contracts\CurrentAuthorizer;
use App\Accounts\Models\Account;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;
use App\Http\Pages\PageDataResolver;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Accounts\AccountResolver;
use App\States\Exceptions\StackTargetRefused;
use Domain\Chat\Data\ChatData;
use Domain\Chat\Dtos\Support\ChatAgent;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Support\AgentList;
use Domain\Chat\Http\Support\ChatWindowReader;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\Exceptions\PrivateRecordMissing;
use Domain\Chat\Support\ViewerChatResolver;
use Illuminate\Container\Attributes\Scoped as ContainerScoped;
use Spatie\LaravelData\Optional;

/**
 * Reads the chat controls and the single conversation selected by this visit.
 *
 * @extends PageDataResolver<ChatData>
 */
#[ContainerScoped]
final class ChatWindowResolver extends PageDataResolver
{
    public function __construct(

        private readonly ViewerChatResolver $chats,
        private readonly ChatRequest $request,
        private readonly CurrentActor $actors,
        private readonly CurrentAuthorizer $authorizer,
        private readonly ChatAgentReader $agents,
        private readonly ChatWindowReader $pages,
        private readonly AgentList $listing,

    ) {}

    protected function resolveValue(): ChatData
    {
        $chats = $this->chats->resolve();
        $selectedAgents = [];
        $selectedInboxId = Optional::create();
        $selectedAgentId = Optional::create();
        $conversation = Optional::create();

        foreach ($this->request->selectedInbox() as $inboxId) {
            $inbox = ChatResolver::one($inboxId)->resolve();
            $inbox->assertAttached($this->actors->actor());
            $members = $inbox->activeActorsOfType(Agent::class);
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
            'canCreateChats' => $this->authorizer->isAuthorizedForModel(Inbox::class, AccessType::Create),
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
