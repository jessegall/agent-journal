<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveChat;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use App\Agents\Models\Agent;
use App\Bus\Attributes\AtomicChildren;
use App\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Lifecycle\AgentLockService;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Jobs\FinishChatRemoval;
use Domain\Chat\Support\ChatCatalogue;
use Generator;
use Illuminate\Contracts\Bus\Dispatcher;

#[AtomicChildren('Deleting the chat agents and requesting removal belong together.')]
final readonly class RemoveChatHandler extends ChatCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private InboxMemberResolver $member,

        #[Resolver]
        private AgentResolver $agent,

        #[Resolver]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private ChatCatalogue $chats,
        private AgentLockService $locks,
        private Dispatcher $jobs,

    ) {}

    /**
     * @return Generator<int, DeleteAgentCommand|LeaveInboxCommand, mixed, null>
     */
    public function handle(RemoveChatCommand $command): Generator
    {
        $inbox = $this->beginRemoval($command->inboxId);

        $agents = $this->lockAgentsOf($inbox);
        $inboxes = $this->inboxesRemovedWith($inbox, $agents);

        foreach ($agents as $agent) {
            yield new DeleteAgentCommand($agent->id);
        }

        $viewers = $this->member->attachedTo([$inbox->id], User::class)->resolve();

        yield new LeaveInboxCommand($inbox->id, $viewers);

        $this->scheduleRemoval($inboxes, $agents);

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

            $locked[$agentId] = $this->locks->lockExclusive($agentId);

            $childIds = $this->agent->childIdsFor($agentId)->resolve();
            array_push($pending, ...$childIds);
        }

        return $locked;
    }

    private function beginRemoval(string $inboxId): Inbox
    {
        $inbox = $this->chats->lockForRemoval($inboxId);
        $inbox->beginRemoval();

        return $inbox;
    }

    /** @return array<string, Agent> */
    private function lockAgentsOf(Inbox $inbox): array
    {
        $members = $this->member->attachedTo([$inbox->id], Agent::class)->resolve();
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
    private function scheduleRemoval(array $inboxes, array $agents): void
    {
        $unique = array_unique($inboxes);
        $inboxIds = array_values($unique);
        $agentIds = array_keys($agents);

        $this->jobs->dispatch(new FinishChatRemoval($inboxIds, $agentIds));
    }
}
