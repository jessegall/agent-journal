<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\JournalProcessSupervisor;
use Domain\Plugins\Commands\FailPluginCheck\FailPluginCheckCommand;
use Domain\Plugins\Commands\MakeDashboard\MakeDashboardCommand;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckLine;
use Domain\Plugins\Support\CheckRunner;
use Domain\Plugins\Support\FolderFilesRequester;
use Domain\Plugins\Support\ReceivedFileDisk;
use Domain\Plugins\Support\SnapshotVolume;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\UniqueFor;
use Throwable;

/**
 * Runs one check: claims it, takes the snapshot of its folder and ends it with the checker's report, or as failed with
 * the reason. A run another worker holds, or one that ended, is left alone, and one of a linked folder waits until a
 * machine sent its files. One run waits in the queue once, however often it is sent.
 */
#[UniqueFor(CheckRunner::CLAIM_SECONDS)]
final class RunPluginCheck implements Job, ShouldBeUniqueUntilProcessing, ShouldQueue
{
    /**
     * Building the checker and reading a large project can take minutes: it runs on the workers for checks.
     */
    public string $connection = 'checks';

    public function __construct(public string $pluginId, public string $runId) {}

    /**
     * What it is the only one of in the queue: its run.
     */
    public function uniqueId(): string
    {
        return $this->runId;
    }

    /**
     * Runs the check when it can claim it, or requests the files it still needs.
     */
    public function handle(
        CheckRunner $runner,
        FolderFilesRequester $requester,
        ReceivedFileDisk $received,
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
            $requester->request($run);

            return;
        }

        foreach ($run->claimFor(CheckRunner::CLAIM_SECONDS) as $claim) {
            if (! $run->isStillGranted()) {
                $commands->dispatch($this->failureOf($claim, PluginCheckRun::GRANT_CHANGED));

                continue;
            }

            $processes->recordStart(CheckLine::workOf($run));

            try {
                $snapshot = $runner->run($this->pluginId, $run->id, $claim);
            } catch (Throwable $failure) {
                report($failure);

                $commands->dispatch($this->failureOf($claim, PluginCheckRun::CHECKER_FAILED));

                continue;
            }

            $finished = Option::fromValue($run->fresh());

            if ($finished->isEmpty()) {
                $snapshots->remove([$snapshot->folder]);

                $received->forget($run->id);

                return;
            }

            $this->renewDashboard($finished->get(), $commands);
        }

        $remaining = Option::fromValue($run->fresh())
            ->filterNot(static fn (PluginCheckRun $check): bool => $check->state->isEnded());

        if ($remaining->isEmpty()) {
            $received->forget($run->id);
        }
    }

    /**
     * Ends the run held by the claim as failed for the reason.
     */
    private function failureOf(string $claim, string $reason): FailPluginCheckCommand
    {
        return new FailPluginCheckCommand($this->pluginId, $this->runId, $claim, $reason);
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
