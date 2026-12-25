<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Domains\ActorIds;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Collection;

/**
 * Says which folders with the session of a chat nobody needs any more: those of subagents that were cleaned up, and those
 * of chats a user deleted. The folder of any other chat stays, however old it is.
 */
final readonly class FinishedChatReader
{
    /**
     * The minutes the program of a chat has to be gone, as it may be started again.
     */
    private const int SETTLE_MINUTES = 5;

    public function __construct(private AgentsApi $agents, private InboxesApi $inboxes) {}

    /**
     * Those of the runs whose chat is done. The one of a subagent whose copy still stands on the machine is not.
     *
     * @param  list<string>  $runIds
     * @param  list<string>  $copyBranches  the branches of the copies on the machine
     * @return list<string>
     */
    public function doneAmong(array $runIds, array $copyBranches): array
    {
        $runs = DriverRun::query()->whereKey($runIds)->get(['id', 'actor_id', 'subject']);
        $actorIds = $runs->pluck('actor_id')->unique()->values()->all();

        $shownActorIds = $this->agents->findMany(AgentFilters::forActors($actorIds)->undismissed(), new ActorIds());
        $inboxIds = $this->existingInboxIdsOf($runs);

        return $runs
            ->whereNotIn('actor_id', $this->busyActorIdsAmong($actorIds, $copyBranches))
            ->filter(static fn (DriverRun $run): bool => ! in_array($run->actor_id, $shownActorIds, true)
                || InboxSubject::inboxIdOf($run->subject)->filterNot($inboxIds->contains(...))->isDefined())
            ->pluck('id')
            ->values()
            ->all();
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
                && ! in_array($chat->copy_branch->getOrElse(''), $copyBranches, true))
            ->pluck('agent_actor_id')
            ->values()
            ->all();
    }

    /**
     * The ids of the inboxes the runs are about that still exist.
     *
     * @param  Collection<int, DriverRun>  $runs
     * @return Collection<int, string>
     */
    private function existingInboxIdsOf(Collection $runs): Collection
    {
        $inboxIds = $runs
            ->flatMap(static fn (DriverRun $run): array => [...InboxSubject::inboxIdOf($run->subject)])
            ->unique()
            ->values();

        return $this->inboxes->findMany(InboxFilters::all()->only($inboxIds->all()))->keys();
    }
}
