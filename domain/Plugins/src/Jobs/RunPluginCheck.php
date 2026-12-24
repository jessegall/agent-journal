<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Shell\Contracts\JournalProcessSupervisor;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckLine;
use Domain\Plugins\Support\FolderFilesRequester;
use Domain\Plugins\Support\ReceivedFileDisk;
use Domain\Plugins\Support\ReleaseChecker;
use Domain\Plugins\Support\RunSnapshotter;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Runs one check, by hand or after edits: claims it, takes the snapshot of its folder and ends it with the checker's
 * report, or as failed with the reason, and tells the actor that started it. A run another worker holds, or one that
 * ended, is left alone, and one of a linked folder waits until a machine sent its files.
 */
final class RunPluginCheck implements Job, ShouldQueue
{
    /**
     * The seconds a worker holds a run before another may take it over, counted again from each batch it checked.
     */
    public const int CLAIM_SECONDS = 900;

    /**
     * Building the checker and reading a large project can take minutes: it runs on the worker for long jobs.
     */
    public string $connection = 'long';

    public function __construct(public string $pluginId, public string $runId) {}

    /**
     * Runs the check when it can claim it, or requests the files it still needs.
     */
    public function handle(
        RunSnapshotter $snapshotter,
        ReleaseChecker $checker,
        FolderFilesRequester $requester,
        ReceivedFileDisk $received,
        Dispatcher $events,
        JournalProcessSupervisor $processes,
    ): void {
        $plugin = Plugin::query()->findOrFail($this->pluginId);
        $run = $plugin->checkRuns()->findOrFail($this->runId);

        if ($run->isWaitingForFolder() && ! $received->has($run->id)) {
            if (! $requester->request($run)) {
                $this->tellEnd($run->refresh(), $events);
            }

            return;
        }

        foreach ($run->claimFor(self::CLAIM_SECONDS) as $claim) {
            $processes->recordStart(CheckLine::workOf($run));

            $this->runHeld($run, $claim, $snapshotter, $checker);

            $this->tellEnd($run->refresh(), $events);
        }

        $this->forgetFilesOnceEnded($run->refresh(), $received);
    }

    /**
     * Removes the files a machine sent for the run once it ended.
     */
    private function forgetFilesOnceEnded(PluginCheckRun $run, ReceivedFileDisk $received): void
    {
        if ($run->state->isEnded()) {
            $received->forget($run->id);
        }
    }

    /**
     * Tells the actor that started the run that it ended; a run another worker took over meanwhile says nothing.
     */
    private function tellEnd(PluginCheckRun $run, Dispatcher $events): void
    {
        if ($run->state->isEnded()) {
            $events->dispatch($run->endedEvent());
        }
    }

    /**
     * Takes the snapshot and ends the held run with its one outcome.
     */
    private function runHeld(
        PluginCheckRun $run,
        string $claim,
        RunSnapshotter $snapshotter,
        ReleaseChecker $checker,
    ): void {
        $snapshot = $snapshotter->snapshotFor($run);

        if (! $snapshot->isCaptured()) {
            $run->failWith($claim, $snapshot->result->value);

            return;
        }

        $advance = $run->advance($claim, ?, ?, self::CLAIM_SECONDS);
        $report = $checker->reportOn($run, $snapshot, $advance);

        if (! $run->endWith($claim, $snapshot, $report)) {
            $run->failWith($claim, PluginCheckRun::GRANT_CHANGED);
        }
    }
}
