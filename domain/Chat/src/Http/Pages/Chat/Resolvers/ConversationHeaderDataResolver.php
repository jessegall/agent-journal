<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Http\Pages\PageDataResolver;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Accounts\AccountResolver;
use Domain\Chat\Data\ConversationHeaderData;
use Domain\Chat\Http\Support\SelectedChat;
use Domain\Chat\Models\Chat;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Access\Gate;
use Spatie\LaravelData\Optional;

/**
 * The shown chat's identity, its agents for the chat bar and what the viewer may open, without its members, unread
 * count, running command or diagnostics.
 *
 * @extends PageDataResolver<ConversationHeaderData>
 */
#[Scoped]
final class ConversationHeaderDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly SelectedChat $selected,
        private readonly CurrentActor $actors,
        private readonly Gate $gate,
    ) {}

    protected function resolveValue(): ConversationHeaderData
    {
        $controls = [
            'canCreateChats' => $this->gate->allows(AccessType::Create->ability(), [Inbox::class, [$this->viewer()]]),
            'addAccountAddress' => $this->addAccountAddress(),
        ];

        return $this->selected->chat()
            ->map(fn (Chat $chat) => ConversationHeaderData::from([...$controls, ...$this->identityOf($chat)]))
            ->getOrCall(fn () => ConversationHeaderData::from([...$controls, 'selectedAgents' => []]));
    }

    /**
     * @return array<string, mixed>
     */
    private function identityOf(Chat $chat): array
    {
        $agent = $this->selected->agentIn($chat);

        return [
            'selectedAgents' => $this->selected->optionsIn($chat),
            'selectedInboxId' => $chat->id,
            'selectedAgentId' => $agent->agentId ?? Optional::create(),
            'sessionId' => $agent?->sessionDetails->sessionId,
            'label' => $chat->asResource()->label,
            'viewer' => $this->actors->actor()->text(),
        ];
    }

    /**
     * The viewer as the one member every new chat starts with, so the inbox policy can judge opening one.
     */
    private function viewer(): ActorReference
    {
        return ActorReference::of($this->actors->actor());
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
}
