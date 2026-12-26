<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\JournalProcessSupervisor;
use Domain\Plugins\Commands\MakeDashboard\MakeDashboardCommand;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckLine;
use Domain\Plugins\Support\CheckRunner;
use Domain\Plugins\Support\FolderFilesRequester;
use Domain\Plugins\Support\ReceivedFileDisk;
use Domain\Plugins\Support\SnapshotVolume;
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
     * Building the checker and reading a large project can take minutes: it runs on the worker for long jobs.
     */
    public string $connection = 'long';

    public function __construct(public string $pluginId, public string $runId) {}

    /**
     * Runs the check when it can claim it, or requests the files it still needs.
     */
    public function handle(
        CheckRunner $runner,
        FolderFilesRequester $requester,
        ReceivedFileDisk $received,
        Dispatcher $events,
        JournalProcessSupervisor $processes,
        CommandBus $commands,
        SnapshotVolume $snapshots,
    ): void {
        $plugins = Plugin::query()->whereKey($this->pluginId);
        $found = PluginCheckRun::queryUnder($plugins)->whereKey($this->runId)->option();

        if ($found->isEmpty()) {
            return;
        }

        $run = $found->get();

        if ($run->isWaitingForFolder() && ! $received->has($run->id)) {
            if (! $requester->request($run)) {
                foreach (Option::fromValue($run->fresh()) as $finished) {
                    $this->tellEnd($finished, $events);
                }
            }

            return;
        }

        foreach ($run->claimFor(CheckRunner::CLAIM_SECONDS) as $claim) {
            $processes->recordStart(CheckLine::workOf($run));

            $snapshot = $runner->run($this->pluginId, $run->id, $claim);

            $finished = Option::fromValue($run->fresh());

            if ($finished->isEmpty()) {
                $snapshots->remove([$snapshot->folder]);

                $received->forget($run->id);

                return;
            }

            $ended = $finished->get();

            $this->tellEnd($ended, $events);

            $this->renewDashboard($ended, $commands);
        }

        $remaining = Option::fromValue($run->fresh())
            ->filterNot(static fn (PluginCheckRun $check): bool => $check->state->isEnded());

        if ($remaining->isEmpty()) {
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
     * Makes the dashboard of the plugin anew from the result, when it shows one.
     */
    private function renewDashboard(PluginCheckRun $run, CommandBus $commands): void
    {
        if (! $run->state->isEnded() || PluginManifest::of($run->release->manifest)->dashboard->isEmpty()) {
            return;
        }

        foreach ($run->root->projectPlugins()->switchedOn()->forProject($run->project_id)->option() as $choice) {
            $commands->dispatch(new MakeDashboardCommand($choice->plugin_id, $choice->id));
        }
    }
}
