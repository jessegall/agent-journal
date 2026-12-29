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
 * Gives a terminal the copies of child agents on its machine it is to remove and those it is to look at, only those of
 * its own user.
 */
final readonly class MachineCopyRound
{
    /**
     * The minutes the program of a child agent has to be gone before its copy is looked at, as it may be started again.
     */
    private const int SETTLE_MINUTES = 5;

    /**
     * How many copies a machine looks at in one round, as a look reads every file of a copy.
     */
    private const int LOOK_LIMIT = 10;

    public function __construct(
        private MachineCopyLog $log,
        private EndedAgentReader $children,
        private AgentCleaner $cleaner,
        private SweepLog $sweepLog,
        private Dispatcher $events,
        private CopyWishFulfiller $wishes,
    ) {}

    /**
     * Notes what the machine found in the copy on the branch, and that it kept one it was to remove. The copy of a child
     * agent nobody comes back to is settled at once, as what was found no longer counts at the next round.
     */
    public function recordState(string $actorId, string $branch, CopyStateData $state, bool $isKept): void
    {
        $chat = $this->chatsOf($actorId, [$branch])->get($branch);

        if ($chat === null) {
            return;
        }

        $this->log->noteState($branch, $state);

        if ($isKept) {
            $this->log->dropRemoval($branch);
        }

        foreach ($this->log->wishOf($branch) as $wish) {
            $this->wishes->fulfil($chat, $branch, $wish);
        }

        if ($this->children->unusedCopiesAmong([$branch]) !== []) {
            $this->settle($chat, $branch);
        }
    }

    /**
     * Cleans up after the child agent, or lists its copy as kept while something keeps it.
     */
    private function settle(TerminalChat $chat, string $branch): void
    {
        $this->cleanUpAfter($chat, $branch);

        if ($this->log->removalOf($branch)->isDefined()) {
            $this->log->dropKept($chat->owner_id, $branch);
        } else {
            $this->log->noteKept($chat->owner_id, $branch, $chat->agent_actor_id);
        }
    }

    /**
     * Records how many bytes the copy on the branch takes.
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
    public function recordRemoval(string $actorId, string $branch, Option $changesFile = new None()): void
    {
        foreach ($this->chatsOf($actorId, [$branch]) as $chat) {
            $this->log->noteGone($branch);

            $this->log->dropKept($chat->owner_id, $branch);

            $this->sweepLog->recordRemovedCopy($branch, $chat->agent_actor_id, $changesFile);

            $this->events->dispatch(new AgentCopyMeasured($chat->agent_actor_id));
        }
    }

    /**
     * The chat behind each of the branches, of the child agents with the same owner as the agent in the terminal.
     *
     * @param  string  $actorId
     * @param  list<string>  $branches
     * @return Collection<string, TerminalChat>
     */
    public function chatsOf(string $actorId, array $branches): Collection
    {
        return TerminalChat::query()
            ->forOwnerOf($actorId)
            ->onBranches($branches)
            ->get()
            ->toBase()
            ->keyBy(static fn (TerminalChat $chat): string => $chat->copy_branch->get());
    }

    /**
     * The chats of the copies somebody waits for that have the same owner as the agent in the terminal, by branch. It
     * asks the database nothing while nobody waits.
     *
     * @param  string  $actorId
     * @return Collection<string, TerminalChat>
     */
    public function wantedChatsOf(string $actorId): Collection
    {
        $branches = $this->log->wantedBranches();

        if ($branches === []) {
            return new Collection();
        }

        return $this->chatsOf($actorId, $branches);
    }

    /**
     * The branches of the copies somebody asked to remove whose program is gone, a few at a time.
     *
     * @param  Collection<string, TerminalChat>  $chats
     * @return list<string>
     */
    public function wishedBranches(Collection $chats): array
    {
        return $chats
            ->where('is_connected', false)
            ->keys()
            ->filter(fn (string $branch): bool => $this->log->wishOf($branch)->isDefined())
            ->shuffle()
            ->take(self::LOOK_LIMIT)
            ->values()
            ->all();
    }

    /**
     * The copies the machine is to remove: those somebody had cleaned up, and those of child agents that are dismissed
     * or deleted, once nothing keeps them. One that got new work keeps its copy; one that is removed by force goes once
     * its program is gone.
     *
     * @param  Collection<string, TerminalChat>  $chats
     * @return list<CopyRemovalData>
     */
    public function removalsAmong(Collection $chats): array
    {
        $branches = $chats->keys()->values()->all();

        $this->log->noteFound($branches);

        foreach ($this->children->unusedCopiesAmong($branches) as $branch) {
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
     * The branches of the copies the machine is to look at: of child agents whose program is gone, a few at a time. One
     * somebody asked to remove comes first, then one whose last look no longer counts, so each gets its turn.
     *
     * @param  Collection<string, TerminalChat>  $chats
     * @return list<string>
     */
    public function pendingBranches(Collection $chats): array
    {
        $settled = now()->subMinutes(self::SETTLE_MINUTES);

        $wished = new Collection($this->wishedBranches($chats));

        return $chats
            ->filter(static fn (TerminalChat $chat): bool => $chat->isOfflineSince($settled))
            ->keys()
            ->filter($this->log->needsLook(?))
            ->reject(fn (string $branch): bool => $this->log->removalOf($branch)->isDefined())
            ->sortBy(fn (string $branch): bool => $this->log->stateOf($branch)->isDefined())
            ->pipe(static fn (Collection $due): Collection => $wished->merge($due)->unique())
            ->take(self::LOOK_LIMIT)
            ->values()
            ->all();
    }

    /**
     * Has the driver of a child agent nobody comes back to clean up after it, unless something keeps its copy.
     */
    private function cleanUpAfter(TerminalChat $chat, string $branch): void
    {
        if ($this->log->removalOf($branch)->isDefined()) {
            return;
        }

        if ($this->cleaner->statusFor($chat->agent_actor_id)->isFree()) {
            $this->cleaner->cleanUp($chat->agent_actor_id);
        }
    }
}
