<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveChat;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Results\AfterCommit;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Jobs\FinishChatRemoval;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\AttachedToScope;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(Chat::class, [new PredicateScope('conversations'), new AttachedToScope()])]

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
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('inbox')]
        private ChatResolver $chat,

        #[Resolver]
        private InboxResolver $inbox,

    ) {}

    /**
     * @return Generator<int, DeleteAgentCommand|RemoveInboxMembersCommand|AfterCommit, mixed, null>
     */
    public function handle(RemoveChatCommand $command): Generator
    {
        $inbox = $this->chat->resolve()->inbox;
        $inbox->beginRemoval();

        $agents = $this->lockAgentsOf($inbox);
        $inboxes = $this->inboxesRemovedWith($inbox, $agents);

        foreach ($agents as $agent) {
            yield new DeleteAgentCommand($agent->id);
        }

        $viewers = $inbox->activeActorsOfType(User::class);

        yield new RemoveInboxMembersCommand($inbox->id, $viewers);
        yield AfterCommit::job($this->removalJob($inboxes, $agents));

        return null;
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, Agent>
     */
    private function lockAgents(array $ids): array
    {
        $locked = [];
        $pending = $ids;

        for ($position = 0; $position < count($pending); $position++) {
            $agentId = $pending[$position];

            if (isset($locked[$agentId])) {
                continue;
            }

            $agent = AgentResolver::locking()->one($agentId)->resolve();
            $locked[$agentId] = $agent;

            array_push($pending, ...$agent->children->pluck('id')->all());
        }

        return $locked;
    }

    /** @return array<string, Agent> */
    private function lockAgentsOf(Inbox $inbox): array
    {
        $members = $inbox->activeActorsOfType(Agent::class);
        $ids = array_map(fn (ActorReference $member) => $member->id, $members);

        return $this->lockAgents($ids);
    }

    /**
     * @param  array<string, Agent>  $agents
     * @return list<string>
     */
    private function inboxesRemovedWith(Inbox $inbox, array $agents): array
    {
        $inboxes = [$inbox->id];

        foreach ($agents as $agent) {
            if ($agent->parent_agent_id === null || ! isset($agents[$agent->parent_agent_id])) {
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
     * @param  array<string, Agent>  $agents
     */
    private function removalJob(array $inboxes, array $agents): FinishChatRemoval
    {
        $unique = array_unique($inboxes);
        $inboxIds = array_values($unique);
        $agentIds = array_keys($agents);

        return new FinishChatRemoval($inboxIds, $agentIds);
    }
}
