<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Domains\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Dto\ProcessProgress;
use App\Engine\Shell\Progress\ProcessProgressReader;
use Domain\Plugins\Contracts\LinkedFolderShell;
use Domain\Plugins\Dto\FolderRequest;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * Keeps a linked folder to one copy at a time: a copy that takes too long, or that no check waits for any more, is
 * stopped on its machine, and the folder is free again only once nothing of it runs there.
 */
final readonly class FolderCopySupervisor
{
    /**
     * The most seconds a copy and its sending may take.
     */
    private const int COPY_SECONDS_LIMIT = 600;

    /**
     * The seconds from a request whose files never came to the next one.
     */
    private const int SECONDS_TO_NEXT = 300;

    public function __construct(
        private Journal $journal,
        private FolderRequestLock $requests,
        private ProcessProgressReader $progress,
    ) {}

    /**
     * Whether the linked folder of the project can be copied now. A request nothing comes of any more is closed.
     */
    public function isFree(string $projectId): bool
    {
        foreach ($this->requests->findOpen($projectId) as $request) {
            if ($this->isAwaited($request) || $this->isRunningAfterStop($request)) {
                return false;
            }

            $this->requests->close($projectId, $request->processId);
        }

        return true;
    }

    /**
     * Which part of the copy its machine did, in percent; none while no machine copies the folder of the project or reported it.
     *
     * @param  string  $projectId
     * @return Option<int>
     */
    public function percentageOf(string $projectId): Option
    {
        return $this->requests->findOpen($projectId)
            ->flatMap($this->printedFor(...))
            ->flatMap($this->progress->progressIn(...))
            ->map(static fn (ProcessProgress $progress): int => $progress->percentage);
    }

    /**
     * What the machine of the request printed so far.
     *
     * @param  FolderRequest  $request
     * @return Option<string>
     */
    private function printedFor(FolderRequest $request): Option
    {
        foreach ($this->shells() as $shell) {
            foreach ($shell->printedBy($request->processId) as $printed) {
                return new Some($printed);
            }
        }

        return new None();
    }

    /**
     * Whether the files of the request can still come: its check waits for them, and its time is not over.
     */
    private function isAwaited(FolderRequest $request): bool
    {
        $secondsLimit = $this->isRunning($request) ? self::COPY_SECONDS_LIMIT : self::SECONDS_TO_NEXT;

        $isWaiting = PluginCheckRun::queryUnder(Plugin::query())->whereKey($request->runId)->queued()->exists();

        return $isWaiting && ! $request->isOlderThan($secondsLimit);
    }

    /**
     * Stops the copy of the request; whether its machine still runs it, which the next round looks at again. One that
     * was not seen for a while is stopped too, as its machine may only have slept.
     */
    private function isRunningAfterStop(FolderRequest $request): bool
    {
        foreach ($this->shells() as $shell) {
            $shell->stop($request->processId);
        }

        return $this->isRunning($request);
    }

    /**
     * Whether a machine still runs the copy of the request, or is still to start it.
     */
    private function isRunning(FolderRequest $request): bool
    {
        return array_any(
            $this->shells(),
            static fn (LinkedFolderShell $shell): bool => $shell->isRunning($request->processId),
        );
    }

    /**
     * What runs scripts on the machines of linked folders.
     *
     * @return list<LinkedFolderShell>
     */
    private function shells(): array
    {
        return $this->journal->extensions()->implementing(LinkedFolderShell::class)->make();
    }
}
