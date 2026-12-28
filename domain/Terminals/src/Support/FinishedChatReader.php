<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Domains\ActorIds;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Terminals\Enums\FinishedChatType;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Collection;

/**
 * Says which folders with the session of a chat nobody needs any more: those of child agents that were cleaned up, and
 * those of chats a user deleted. The folder of any other chat stays, however old it is.
 */
final readonly class FinishedChatReader
{
    /**
     * The minutes the program of a chat has to be gone, as it may be started again.
     */
    private const int SETTLE_MINUTES = 5;

    /**
     * How many runs are looked up at once, as a machine names all it has a folder of.
     */
    private const int READ_AT_ONCE = 200;

    public function __construct(
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private DriverRunStore $runs,
    ) {}

    /**
     * Those of the runs whose chat is done. The one of a child agent whose copy still stands on the machine is not.
     *
     * @param  list<string>  $runIds
     * @param  list<string>  $copyBranches  the branches of the copies on the machine
     * @return list<string>
     */
    public function doneAmong(array $runIds, array $copyBranches): array
    {
        return array_map(strval(...), array_keys($this->typesAmong($runIds, $copyBranches)));
    }

    /**
     * Why each of those runs is done, by its id.
     *
     * @param  list<string>  $runIds
     * @param  list<string>  $copyBranches  the branches of the copies on the machine
     * @return array<string, FinishedChatType>
     */
    public function typesAmong(array $runIds, array $copyBranches): array
    {
        $parts = array_map($this->typesIn(?, $copyBranches), array_chunk($runIds, self::READ_AT_ONCE));

        return array_merge(...$parts);
    }

    /**
     * Why each run of the part is done, by its id.
     *
     * @param  list<string>  $runIds
     * @param  list<string>  $copyBranches  the branches of the copies on the machine
     * @return array<string, FinishedChatType>
     */
    private function typesIn(array $runIds, array $copyBranches): array
    {
        $runs = $this->runs->findManyById($runIds);
        $actorIds = $runs->pluck('actorId')->unique()->values()->all();
        $agentIds = $this->agents->findMany(AgentFilters::forActors($actorIds), new ActorIds());
        $retainedIds = $this->agents->findMany(AgentFilters::forActors($actorIds)->retained(), new ActorIds());
        $inboxIds = $this->existingInboxIdsOf($runs);
        $types = [];

        foreach ($runs->whereNotIn('actorId', $this->busyActorIdsAmong($actorIds, $copyBranches)) as $run) {
            if (! in_array($run->actorId, $agentIds, true)) {
                $types[$run->id] = FinishedChatType::DeletedAgent;
            } elseif (! in_array($run->actorId, $retainedIds, true)) {
                $types[$run->id] = FinishedChatType::CleanedUpAgent;
            } elseif (InboxSubject::inboxIdOf($run->subject)->filterNot($inboxIds->contains(...))->isDefined()) {
                $types[$run->id] = FinishedChatType::DeletedChat;
            }
        }

        return $types;
    }

    /**
     * Those of the actors that worked a moment ago, or whose copy is on one of the branches.
     *
     * @param  list<string>  $actorIds
     * @param  list<string>  $copyBranches
     * @return list<string>
     */
    private function busyActorIdsAmong(array $actorIds, array $copyBranches): array
    {
        $settled = now()->subMinutes(self::SETTLE_MINUTES);

        return TerminalChat::query()
            ->forAgents($actorIds)
            ->get()
            ->reject(static fn (TerminalChat $chat): bool => $chat->isOfflineSince($settled)
                && $chat->copy_branch->filter(in_array(?, $copyBranches, true))->isEmpty())
            ->pluck('agent_actor_id')
            ->values()
            ->all();
    }

    /**
     * The ids of the inboxes the runs are about that still exist.
     *
     * @param  Collection<string, covariant DriverRunContract>  $runs
     * @return Collection<int, string>
     */
    private function existingInboxIdsOf(Collection $runs): Collection
    {
        $inboxIds = $runs
            ->flatMap(static fn (DriverRunContract $run): array => [...InboxSubject::inboxIdOf($run->subject)])
            ->unique();

        return $this->inboxes->findMany(InboxFilters::all()->only($inboxIds->values()->all()))->keys();
    }
}
