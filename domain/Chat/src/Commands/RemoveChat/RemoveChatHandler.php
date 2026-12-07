<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveChat;

use App\Access\Models\User;
use App\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Results\AfterCommit;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Jobs\FinishChatRemoval;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\AttachedToScope;
use Generator;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(Chat::class, [new PredicateScope('conversations'), new AttachedToScope()])]

#[Scoped(Agent::class, new PredicateScope('activeMemberOfInbox', new Bind('inboxId')))]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Removes a group chat the caller is in: its agents are deleted, its viewers leave, and the rest of the removal runs
 * after the commit.
 */
final readonly class RemoveChatHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     * @param  AgentResolver<Collection<int, Agent>>  $agents
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('inbox')]
        private ChatResolver $chat,

        #[Resolve(Resolve::COLLECTION), Lock]
        private AgentResolver $agents,

        #[Resolver]
        private InboxResolver $inbox,

    ) {}

    /**
     * @return Generator<int, DeleteAgentCommand|RemoveInboxMembersCommand|AfterCommit, mixed, void>
     */
    public function handle(RemoveChatCommand $command): Generator
    {
        $inbox = $this->chat->resolve()->inbox;

        $inbox->beginRemoval();

        $agents = $this->agentsRemovedWith($this->agents->resolve());
        $inboxes = $this->inboxesRemovedWith($inbox, $agents);

        foreach ($agents as $agent) {
            yield new DeleteAgentCommand($agent->id);
        }

        $viewers = $inbox->activeActorsOfType(User::class);

        yield new RemoveInboxMembersCommand($inbox->id, $viewers);
        yield AfterCommit::job($this->removalJob($inboxes, $agents));
    }

    /**
     * The agents of the chat and every agent under them, each once, read under the members' lock.
     *
     * @param  Collection<int, Agent>  $members
     * @return list<Agent>
     */
    private function agentsRemovedWith(Collection $members): array
    {
        $agents = [];

        foreach ($members as $member) {
            foreach ($member->withDescendants() as $agent) {
                $agents[$agent->id] = $agent;
            }
        }

        return array_values($agents);
    }

    /**
     * The chat's inbox and the private chat of each removed agent with the removed agent that dispatched it.
     *
     * @param  list<Agent>  $agents
     * @return list<string>
     */
    private function inboxesRemovedWith(Inbox $inbox, array $agents): array
    {
        $inboxes = [$inbox->id];
        $agentIds = array_map(self::idOf(...), $agents);

        foreach ($agents as $agent) {
            if (! $this->hasParentInChat($agent, $agentIds)) {
                continue;
            }

            $privateChat = $this->inbox->sharedWithParentFor($agent)->resolve();

            if ($privateChat->isDefined()) {
                $inboxes[] = $privateChat->get()->id;
            }
        }

        return $inboxes;
    }

    /**
     * @param  list<string>  $inboxes
     * @param  list<Agent>  $agents
     */
    private function removalJob(array $inboxes, array $agents): FinishChatRemoval
    {
        $unique = array_unique($inboxes);
        $inboxIds = array_values($unique);
        $agentIds = array_map(self::idOf(...), $agents);

        return new FinishChatRemoval($inboxIds, $agentIds);
    }

    private static function idOf(Agent $agent): string
    {
        return $agent->id;
    }

    /** @param  array<array-key, mixed>  $agentIds */
    private function hasParentInChat(Agent $agent, array $agentIds): bool
    {
        return in_array($agent->parent_agent_id, $agentIds, true);
    }
}
