<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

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
use Domain\Chat\Dtos\Support\AttachedChatSelection;
use Domain\Chat\Dtos\Support\ChatAgent;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Support\AgentList;
use Domain\Chat\Http\Support\AttachedChatResolver;
use Domain\Chat\Http\Support\ConversationPager;
use Domain\Chat\Models\Chat;
use Domain\Chat\Support\ChatAgentCatalogue;
use Domain\Chat\Support\Exceptions\PrivateRecordMissing;
use Domain\Chat\Support\ViewerChatResolver;
use Illuminate\Container\Attributes\Scoped as ContainerScoped;
use Illuminate\Contracts\Auth\Access\Gate;
use Spatie\LaravelData\Optional;

/**
 * Reads the chat controls and the single conversation selected by this visit.
 *
 * @extends PageDataResolver<ChatData>
 */
#[ContainerScoped]
final class ChatWindowDataResolver extends PageDataResolver
{
    public function __construct(

        private readonly ViewerChatResolver $chats,
        private readonly ChatRequest $request,
        private readonly CurrentActor $actors,
        private readonly Gate $gate,
        private readonly ChatAgentCatalogue $agents,
        private readonly ConversationPager $pages,
        private readonly AgentList $listing,

    ) {}

    protected function resolveValue(): ChatData
    {
        $chats = $this->chats->resolve();
        $selectedAgents = [];
        $selectedInboxId = Optional::create();
        $selectedAgentId = Optional::create();
        $conversation = Optional::create();

        $selectedInbox = $this->request->selectedInbox();

        if ($selectedInbox->isDefined()) {
            $selection = new AttachedChatSelection($this->actors->actor(), $selectedInbox->get());
            $inbox = AttachedChatResolver::of($selection)->resolve();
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
            'canCreateChats' => $this->gate->allows(AccessType::Create->ability(), Inbox::class),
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
        if ($this->hasUnexpectedMemberCount($members)) {
            return null;
        }

        return $this->visibleOrPrivate($members[0]->id);
    }

    private function agentIdOf(ChatAgent|null $agent = null): string|Optional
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

    /**
     * @param  array<array-key, mixed>  $members
     */
    private function hasUnexpectedMemberCount(array $members): bool
    {
        return count($members) !== 1;
    }
}
