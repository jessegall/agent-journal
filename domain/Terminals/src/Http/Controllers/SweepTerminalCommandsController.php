<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Shell\EndedCommandReader;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Http\Requests\TerminalCommandsRequest;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\ContainerNotices;
use Domain\Terminals\Support\EndedAgentReader;
use Domain\Terminals\Support\FinishedChatReader;
use Domain\Terminals\Support\IdleAgentReader;
use Domain\Terminals\Support\MachineCacheStorage;
use Domain\Terminals\Support\MachineCopyRound;
use Domain\Terminals\Support\MachineDiskCache;
use Domain\Terminals\Support\MachineSizeCache;
use Domain\Terminals\Support\RestartReport;
use Domain\Terminals\Support\SweepLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

/**
 * Says which of the commands that run on a user's machine are over, and which of the agents with a container or a copy
 * of a project there, so its terminal clears what is left of them. It writes down what was ended or has no owner.
 */
final readonly class SweepTerminalCommandsController
{
    public function __construct(
        private EndedCommandReader $commands,
        private EndedAgentReader $ended,
        private IdleAgentReader $idleAgents,
        private SweepLog $log,
        private ContainerNotices $notices,
        private MachineCopyRound $copies,
        private FinishedChatReader $chats,
        private MachineSizeCache $machineSizes,
        private MachineCacheStorage $machineCache,
        private MachineDiskCache $machineDisks,
        private ActorUserReader $users,
        private RestartReport $restart,
    ) {}

    /**
     * Those of the named commands and runs that are over, and of the copies that nobody needs any more. Of an agent that
     * rests the containers are not needed now; of one a user comes back to that holds for its test containers only.
     */
    public function __invoke(TerminalCommandsRequest $request): JsonResponse
    {
        $runningIds = $request->runningIds();
        $isMinuteRound = $request->exists('running');

        $this->log->record($request->sweptIds());
        $this->log->recordUnowned($this->commands->unownedAmong($runningIds));

        foreach ($request->clearedRunId() as $runId) {
            $this->log->recordContainers($runId, $request->stoppedContainers(), $request->removedContainers());

            $this->notices->notifyStopped($runId, $request->stoppedContainers());
        }

        foreach ($request->sweptRunId() as $runId) {
            $this->log->recordLeft($runId, $request->leftCommand());
        }

        $this->notices->notifyUnused($request->composeProjects());

        $actorId = ActAsDriverRun::runOf($request)->actorId;

        foreach ($request->reportedStart() as $startedAt) {
            $this->restart->record($actorId, $startedAt, $request->folderRunIds(), $request->aliveIds());
        }

        $this->recordCopies($request, $actorId);

        $this->recordSizes($request, $actorId);
        $cacheToClear = $this->recordCache($request, $actorId);

        $copies = $this->copies->chatsOf($actorId, $request->copyBranches());
        // Only the round of every minute names running commands, and it gets the copies somebody waits for.
        $wanted = $this->wantedCopies($isMinuteRound, $actorId);
        $endedRunIds = $this->ended->endedAmong($request->runIds());

        [$reporting, $lasting] = $this->idleAgents
            ->idleAmong(array_values(array_diff($request->runIds(), $endedRunIds)))
            ->partition(static fn (TerminalChat $chat): bool => $chat->ends_with_report);

        return new JsonResponse([
            // A client of before the removals takes the branches from this list, and never removes one with work in it.
            'ended' => [
                ...$this->commands->endedAmong($runningIds),
                ...$endedRunIds,
                ...$this->ended->unusedCopiesAmong($request->copyBranches()),
            ],
            'idle' => $reporting->keys(),
            'idleTests' => $lasting->keys(),
            'copyRemovals' => $this->copies->removalsAmong($copies->union($wanted)),
            'copiesToRead' => $this->branchesToRead($isMinuteRound, $wanted, $copies),
            'doneChats' => $this->chats->doneAmong($request->chatRunIds(), $request->copyBranches()),
            'cacheToClear' => $cacheToClear,
        ]);
    }

    /**
     * Records the machine caches measured in this round and gives the machine its clearing amounts.
     *
     * @param  TerminalCommandsRequest  $request
     * @param  string  $actorId
     * @return array<string, int>
     */
    private function recordCache(TerminalCommandsRequest $request, string $actorId): array
    {
        $shares = $request->cacheShares();

        if ($shares === []) {
            return [];
        }

        $machine = $this->machineOf($request, $actorId);
        $clearedAt = $request->integer('cacheClearedAt');

        return $this->machineCache->record($machine, $shares, $clearedAt);
    }

    /**
     * Keeps what the folders on the machine take, when it measured them.
     */
    private function recordSizes(TerminalCommandsRequest $request, string $actorId): void
    {
        foreach ($request->temporaryBytes() as $bytes) {
            $this->machineSizes->record(HealthMeasure::TemporaryFiles, $this->machineOf($request, $actorId), $bytes);
        }

        foreach ($request->diskSpace() as $space) {
            $this->machineDisks->record($this->machineOf($request, $actorId), $space);
        }

        foreach ($request->chatFolderBytes() as $bytes) {
            $this->machineSizes->record(HealthMeasure::ChatFolders, $request->measuredProject(), $bytes);
        }
    }

    /**
     * The machine that reports, or the user it belongs to while the journal does not know the machine.
     */
    private function machineOf(TerminalCommandsRequest $request, string $actorId): string
    {
        $machineId = MachineAgent::query()
            ->forRun(ActAsDriverRun::recordOf($request)->id)
            ->value('machine_id');

        return $machineId ?? $this->users->userIdOf($actorId);
    }

    /**
     * Writes down what the machine found in a copy, or that it removed one.
     */
    private function recordCopies(TerminalCommandsRequest $request, string $actorId): void
    {
        foreach ($request->readBranch() as $branch) {
            foreach ($request->copyState() as $state) {
                $this->copies->recordState($actorId, $branch, $state, $request->hasKeptCopy());
            }

            foreach ($request->copyBytes() as $bytes) {
                $this->copies->recordSize($actorId, $branch, $bytes);
            }
        }

        foreach ($request->removedBranch() as $branch) {
            $this->copies->recordRemoval($actorId, $branch, $request->keptChangesFile());
        }

        foreach ($request->removedFolder() as $folder) {
            $this->log->recordRemovedFolder($folder);
        }
    }

    /**
     * The copies somebody waits for, in the round of every minute.
     *
     * @param  bool  $isMinuteRound
     * @param  string  $actorId
     * @return Collection<string, TerminalChat>
     */
    private function wantedCopies(bool $isMinuteRound, string $actorId): Collection
    {
        if (! $isMinuteRound) {
            return new Collection();
        }

        return $this->copies->wantedChatsOf($actorId);
    }

    /**
     * The branches whose copies are read.
     *
     * @param  bool  $isMinuteRound
     * @param  Collection<string, TerminalChat>  $wanted
     * @param  Collection<array-key, mixed>  $copies
     * @return list<string>
     */
    private function branchesToRead(bool $isMinuteRound, Collection $wanted, Collection $copies): array
    {
        if ($isMinuteRound) {
            return $this->copies->wishedBranches($wanted);
        }

        return $this->copies->pendingBranches($copies);
    }
}
