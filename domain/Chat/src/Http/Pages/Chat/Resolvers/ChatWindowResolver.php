<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Accounts\Models\Account;
use App\Agents\Models\Agent;
use App\Http\Pages\Resolver;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\States\Exceptions\StackTargetRefused;
use App\Support\Exceptions\PrivateRecordMissing;
use Domain\Chat\Data\AgentPageData;
use Domain\Chat\Data\ChatWindowData;
use Domain\Chat\Data\ChatWindowDataFields;
use Domain\Chat\Dtos\Support\ChatAgent;
use Domain\Chat\Http\Requests\ConversationRequest;
use Domain\Chat\Http\Support\AgentList;
use Domain\Chat\Repositories\Support\ChatWindowReader;
use Domain\Chat\Support\ChatAgents;
use Domain\Chat\Support\ChatCatalogue;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * Reads the chat controls and the single conversation selected by this visit.
 *
 * @extends Resolver<ChatWindowData>
 */
final class ChatWindowResolver extends Resolver
{
    public function __construct(
        private readonly ConversationRequest $request,
        private readonly ChatAgents $agents,
        private readonly ChatWindowReader $pages,
        private readonly ChatCatalogue $chats,
        private readonly AgentList $listing,
    ) {}

    public function resolve(): ChatWindowData
    {
        $fields = ChatWindowData::build();
        $chosenInbox = $this->request->chosenInbox();

        if ($chosenInbox->isEmpty()) {
            return $this->fillShell($fields, $this->listing->firstPageWith([]))->finish();
        }

        $inbox = $this->chats->attached($chosenInbox->get());
        $agent = $this->agentOf($inbox);
        $conversation = $this->pages->pageFor($agent->getOrElse(null), $inbox, $this->request->dockToken());

        return $this->fillShell($fields, $this->listing->firstPageWith($this->idOf($agent)))
            ->selectedInboxId($inbox->id)
            ->selectedAgentId($agent->map(fn (ChatAgent $shown) => $shown->agentId)->getOrElse(Optional::create()))
            ->conversation($conversation)
            ->finish();
    }

    private function fillShell(ChatWindowDataFields $fields, AgentPageData $page): ChatWindowDataFields
    {
        $chats = $this->chats->joined()->limit(InboxMember::ATTACHED_LIMIT)->get();

        return $fields->agents($page->agents)
            ->nextAgents($page->next)
            ->chats($this->pages->summariesOf($chats))
            ->canCreateChats($this->chats->canCreate())
            ->addAccountAddress($this->addAccountAddress());
    }

    /**
     * The agent a chat is with when it holds exactly one; a chat of several agents, or of none, is with no one agent.
     *
     * @return Option<ChatAgent>
     */
    private function agentOf(Inbox $inbox): Option
    {
        $agents = InboxMember::resolveAttachedTo([$inbox->id], Agent::class);

        if (count($agents) !== 1) {
            return None::create();
        }

        return new Some($this->visibleOrPrivate($agents[0]->id));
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
     * @param  Option<ChatAgent>  $agent
     * @return list<string>
     */
    private function idOf(Option $agent): array
    {
        return $agent->map(fn (ChatAgent $shown) => [$shown->agentId])->getOrElse([]);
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
