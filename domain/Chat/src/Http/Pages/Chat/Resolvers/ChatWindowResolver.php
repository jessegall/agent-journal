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
use Domain\Chat\Data\ChatWindowData;
use Domain\Chat\Data\ChatWindowDataFields;
use Domain\Chat\Dtos\Support\ChatAgent;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Support\AgentList;
use Domain\Chat\Http\Support\ChatWindowReader;
use Domain\Chat\Support\ChatAgents;
use Domain\Chat\Support\ChatCatalogue;
use Spatie\LaravelData\Optional;

/**
 * Reads the chat controls and the single conversation selected by this visit.
 *
 * @extends Resolver<ChatWindowData>
 */
final class ChatWindowResolver extends Resolver
{
    public function __construct(
        private readonly ChatRequest $request,
        private readonly ChatAgents $agents,
        private readonly ChatWindowReader $pages,
        private readonly ChatCatalogue $chats,
        private readonly AgentList $listing,
    ) {}

    public function resolve(): ChatWindowData
    {
        $fields = $this->fillShell(ChatWindowData::build());
        $chosenInbox = $this->request->chosenInbox();

        if ($chosenInbox->isEmpty()) {
            return $fields->selectedAgents([])->finish();
        }

        return $this->withInbox($fields, $chosenInbox->get());
    }

    private function withInbox(ChatWindowDataFields $fields, string $inboxId): ChatWindowData
    {
        $inbox = $this->chats->attached($inboxId);
        $members = InboxMember::resolveAttachedTo([$inbox->id], Agent::class);
        $memberIds = array_map(fn (ActorReference $member) => $member->id, $members);
        $selected = $this->listing->selected($memberIds);
        $chosen = $fields->selectedAgents($selected)->selectedInboxId($inbox->id);

        if (count($members) !== 1) {
            $conversation = $this->pages->pageFor(null, $inbox);

            return $chosen->conversation($conversation)->finish();
        }

        $agent = $this->visibleOrPrivate($members[0]->id);
        $conversation = $this->pages->pageFor($agent, $inbox);

        return $chosen->selectedAgentId($agent->agentId)->conversation($conversation)->finish();
    }

    private function fillShell(ChatWindowDataFields $fields): ChatWindowDataFields
    {
        $chats = $this->chats->joined()->limit(InboxMember::ATTACHED_LIMIT)->get();

        return $fields->chats($this->pages->summariesOf($chats))
            ->canCreateChats($this->chats->canCreate())
            ->addAccountAddress($this->addAccountAddress());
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
