<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Drivers\CleanUp\AgentCleaner;
use App\Engine\Drivers\CleanUp\Events\AgentCopyMeasured;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Terminals\Data\CopyRemovalData;
use Domain\Terminals\Data\CopyStateData;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Collection;

/**
 * Says to a terminal which copies of subagents on its machine it is to remove and which it is to look at. A machine is
 * asked only about the copies of its own user.
 */
final readonly class MachineCopyRound
{
    /**
     * The minutes the program of a subagent has to be gone before its copy is looked at, as it may be started again.
     */
    private const int SETTLE_MINUTES = 5;

    /**
     * How many copies a machine looks at in one round, as a look reads every file of a copy.
     */
    private const int LOOK_LIMIT = 10;

    public function __construct(
        private MachineCopyLog $log,
        private EndedSubagentReader $subagents,
        private AgentCleaner $cleaner,
        private SweptCommandLog $sweptLog,
        private Dispatcher $events,
    ) {}

    /**
     * Notes what the machine found in the copy on the branch, and that it kept one it was to remove.
     */
    public function recordState(string $actorId, string $branch, CopyStateData $state, bool $isKept): void
    {
        if (! $this->chatsOf($actorId, [$branch])->has($branch)) {
            return;
        }

        $this->log->noteState($branch, $state);

        if ($isKept) {
            $this->log->dropRemoval($branch);
        }
    }

    /**
     * Tells how many bytes the copy on the branch takes.
     */
    public function recordSize(string $actorId, string $branch, int $bytes): void
    {
        foreach ($this->chatsOf($actorId, [$branch]) as $chat) {
            $this->events->dispatch(new AgentCopyMeasured($chat->agent_actor_id, new Some($bytes)));
        }
    }

    /**
     * Notes that the machine removed the copy on the branch, and where its loose files are kept.
     *
     * @param  string  $actorId
     * @param  string  $branch
     * @param  Option<string>  $changesFile
     * @return void
     */
    public function recordRemoval(string $actorId, string $branch, Option $changesFile): void
    {
        foreach ($this->chatsOf($actorId, [$branch]) as $chat) {
            $this->log->forget($branch);
            $this->sweptLog->recordRemovedCopy($branch, $chat->agent_actor_id, $changesFile);
            $this->events->dispatch(new AgentCopyMeasured($chat->agent_actor_id, new None()));
        }
    }

    /**
     * The chat behind each of the branches, of the subagents with the same owner as the agent in the terminal.
     *
     * @param  string  $actorId
     * @param  list<string>  $branches
     * @return Collection<string, TerminalChat>
     */
    public function chatsOf(string $actorId, array $branches): Collection
    {
        $ownerIds = TerminalChat::query()->forAgent($actorId)->textsOf('owner_id');

        return TerminalChat::query()
            ->whereIn('owner_id', $ownerIds)
            ->onBranches($branches)
            ->get()
            ->toBase()
            ->keyBy(static fn (TerminalChat $chat): string => $chat->copy_branch->get());
    }

    /**
     * The copies the machine is to remove: those somebody had cleaned up, and those of subagents that are dismissed or
     * deleted, once nothing keeps them. One that got new work keeps its copy; one that is removed by force goes once its
     * program is gone.
     *
     * @param  Collection<string, TerminalChat>  $chats
     * @return list<CopyRemovalData>
     */
    public function removalsAmong(Collection $chats): array
    {
        foreach ($this->subagents->unusedCopiesAmong($chats->keys()->values()->all()) as $branch) {
            $this->cleanUpAfter($chats[$branch], $branch);
        }

        foreach ($chats->where('is_connected', true)->keys() as $branch) {
            $this->log->dropRemovalUnlessForced($branch);
        }

        return $chats
            ->where('is_connected', false)
            ->keys()
            ->flatMap(fn (string $branch): array => [...$this->log->removalOf($branch)])
            ->values()
            ->all();
    }

    /**
     * The branches of the copies the machine is to look at: of subagents whose program is gone, a few at a time.
     *
     * @param  Collection<string, TerminalChat>  $chats
     * @return list<string>
     */
    public function branchesToRead(Collection $chats): array
    {
        $settled = now()->subMinutes(self::SETTLE_MINUTES);

        return $chats
            ->filter(static fn (TerminalChat $chat): bool => $chat->isOfflineSince($settled))
            ->keys()
            ->filter(fn (string $branch): bool => $this->log->needsLook($branch))
            ->reject(fn (string $branch): bool => $this->log->removalOf($branch)->isDefined())
            ->take(self::LOOK_LIMIT)
            ->values()
            ->all();
    }

    /**
     * Has the driver of a subagent nobody comes back to clean up after it, unless something keeps its copy.
     */
    private function cleanUpAfter(TerminalChat $chat, string $branch): void
    {
        if ($this->log->removalOf($branch)->isDefined()) {
            return;
        }

        if ($this->cleaner->answerFor($chat->agent_actor_id)->isYes()) {
            $this->cleaner->cleanUp($chat->agent_actor_id);
        }
    }
}
