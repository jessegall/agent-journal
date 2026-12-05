<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveChat;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use App\Agents\Models\Agent;
use App\Bus\Attributes\AtomicChildren;
use App\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use App\Inboxes\Models\InboxMember;
use App\Support\Lifecycle\AgentLocks;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Jobs\FinishChatRemoval;
use Domain\Chat\Support\ChatCatalogue;
use Generator;
use Illuminate\Contracts\Bus\Dispatcher;

#[AtomicChildren('Deleting the chat agents and requesting removal belong together.')]
final readonly class RemoveChatHandler extends ChatCommandHandler
{
    public function __construct(
        private ChatCatalogue $chats,
        private AgentLocks $locks,
        private Dispatcher $jobs,
    ) {}

    /**
     * @return Generator<int, DeleteAgentCommand|LeaveInboxCommand, mixed, null>
     */
    public function handle(RemoveChatCommand $command): Generator
    {
        $inbox = $this->chats->lockForRemoval($command->inboxId);
        $inbox->beginRemoval();

        $members = InboxMember::resolveAttachedTo([$inbox->id], Agent::class);
        $agents = $this->lockAgents(array_map(fn (ActorReference $member) => $member->id, $members));
        $inboxes = [$inbox->id];

        foreach ($agents as $agent) {
            if ($agent->parent_agent_id === null || ! isset($agents[$agent->parent_agent_id])) {
                continue;
            }

            $privateChat = $agent->findInboxSharedWithParent();

            if ($privateChat !== null) {
                $inboxes[] = $privateChat->id;
            }
        }

        foreach ($agents as $agent) {
            yield new DeleteAgentCommand($agent->id);
        }

        $viewers = InboxMember::resolveAttachedTo([$inbox->id], User::class);

        yield new LeaveInboxCommand($inbox->id, $viewers);

        $this->jobs->dispatch(new FinishChatRemoval(array_values(array_unique($inboxes)), array_keys($agents)));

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

            $childIds = Agent::query()->childrenOf([$agentId])->pluck('id')->all();
            array_push($pending, ...$childIds);
        }

        return $locked;
    }
}
