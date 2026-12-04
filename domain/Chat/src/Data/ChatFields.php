<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Http\Creation\Exceptions\MissingFields;
use Spatie\LaravelData\Optional;

abstract class ChatFields
{
    /**
     * @var list<AgentOptionData>
     */
    private array $agents;

    private string|Optional $selectedAgentId;

    private ConversationData|Optional $conversation;

    /**
     * @var list<ChatSummaryData>
     */
    private array $chats = [];

    private bool $canCreateChats = false;

    private string|Optional $selectedInboxId;

    private string|Optional $addAccountAddress;

    private AgentPageCursorData|Optional $nextAgents;

    /**
     * Starts with optional selection and conversation data absent.
     */
    public function __construct()
    {
        $this->addAccountAddress = Optional::create();
        $this->selectedAgentId = Optional::create();
        $this->conversation = Optional::create();
        $this->selectedInboxId = Optional::create();
        $this->nextAgents = Optional::create();
    }

    /**
     * @param  list<AgentOptionData>  $agents
     */
    public function agents(array $agents): static
    {
        $this->agents = $agents;

        return $this;
    }

    /**
     * The agent selected in the current visit.
     */
    public function selectedAgentId(string|Optional $agentId): static
    {
        $this->selectedAgentId = $agentId;

        return $this;
    }

    /**
     * The conversation selected for the current visit.
     */
    public function conversation(ConversationData|Optional $conversation): static
    {
        $this->conversation = $conversation;

        return $this;
    }

    /**
     * @param  list<ChatSummaryData>  $chats
     */
    public function chats(array $chats): static
    {
        $this->chats = $chats;

        return $this;
    }

    /**
     * Whether the viewer can open another conversation.
     */
    public function canCreateChats(bool $canCreateChats): static
    {
        $this->canCreateChats = $canCreateChats;

        return $this;
    }

    /**
     * The inbox selected in the current visit.
     */
    public function selectedInboxId(string|Optional $inboxId): static
    {
        $this->selectedInboxId = $inboxId;

        return $this;
    }

    /**
     * Where the account wizard opens, given only while no account is signed in.
     */
    public function addAccountAddress(string|Optional $address): static
    {
        $this->addAccountAddress = $address;

        return $this;
    }

    /**
     * The cursor available when more agent choices remain.
     */
    public function nextAgents(AgentPageCursorData|Optional $agents): static
    {
        $this->nextAgents = $agents;

        return $this;
    }

    /**
     * @template T of ChatData|ChatWindowData
     *
     * @param  class-string<T>  $type
     * @return T
     */
    protected function complete(string $type): ChatData|ChatWindowData
    {
        if (! isset($this->agents)) {
            throw MissingFields::forType($type, 'agents');
        }

        return new $type(
            agents: $this->agents,
            selectedAgentId: $this->selectedAgentId,
            conversation: $this->conversation,
            chats: $this->chats,
            canCreateChats: $this->canCreateChats,
            selectedInboxId: $this->selectedInboxId,
            addAccountAddress: $this->addAccountAddress,
            nextAgents: $this->nextAgents,
        );
    }
}
