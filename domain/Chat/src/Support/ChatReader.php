<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Accounts\Contracts\StartAccounts;
use App\Exceptions\PrivateRecordMissing;
use App\Exceptions\StackTargetRefused;
use App\Models\Agents\Agent;
use App\Models\Inboxes\Inbox;
use App\Models\Inboxes\InboxMember;
use App\Sessions\Contracts\AgentDirectory;
use App\Support\HomeAgent;
use Domain\Chat\Data\AgentPageData;
use Domain\Chat\Data\ChatFields;
use Domain\Chat\Http\Requests\ConversationRequest;
use Domain\Chat\Resolvers\Support\ChatWindowReader;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/** Reads the chat controls and the single conversation selected by this visit. */
final readonly class ChatReader
{
    public function __construct(
        private AgentDirectory $agents,
        private ChatWindowReader $pages,
        private ChatDirectory $chats,
        private AgentList $listing,
        private StartAccounts $startAccounts,
    ) {}

    /**
     * @template T of ChatFields
     *
     * @param  T  $fields
     * @return T
     */
    public function fill(ConversationRequest $input, ChatFields $fields): ChatFields
    {
        $chosenInbox = $input->chosenInbox();

        if ($chosenInbox->isEmpty()) {
            return $this->fillShell($fields, $this->listing->firstPageWith([]));
        }

        $inbox = $this->chats->attached($chosenInbox->get());
        $agent = $this->agentOf($inbox);

        return $this->fillShell($fields, $this->listing->firstPageWith($this->idOf($agent)))
            ->selectedInboxId($inbox->id)
            ->selectedAgentId($agent->map(fn (HomeAgent $shown) => $shown->agentId)->getOrElse(Optional::create()))
            ->conversation($this->pages->pageFor($agent->getOrElse(null), $inbox, $input->dockToken()));
    }

    /**
     * @template T of ChatFields
     *
     * @param  T  $fields
     * @return T
     */
    private function fillShell(ChatFields $fields, AgentPageData $page): ChatFields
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
     * @return Option<HomeAgent>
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
     * The account wizard's address while no account is signed in, so the page offers it in place of the conversation.
     */
    private function addAccountAddress(): string|Optional
    {
        if ($this->startAccounts->hasSignedInAccount()) {
            return Optional::create();
        }

        return route('accounts.accounts', ['add' => '1'], false);
    }

    /** @param Option<HomeAgent> $agent
     * @return list<string>
     */
    private function idOf(Option $agent): array
    {
        return $agent->map(fn (HomeAgent $shown) => [$shown->agentId])->getOrElse([]);
    }

    /**
     * The chosen agent when the reader sees it; one it may not see answers as a missing record does, with no title.
     *
     * @throws PrivateRecordMissing
     */
    private function visibleOrPrivate(string $agentId): HomeAgent
    {
        try {
            return $this->agents->visibleAgent($agentId);
        } catch (StackTargetRefused $refused) {
            throw PrivateRecordMissing::forReader($refused);
        }
    }
}
