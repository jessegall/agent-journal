<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use Domain\Plugins\Contracts\PluginChecker;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckoutSnapshotter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Runs one manual check: claims it, takes the snapshot of its checkout and ends it with the checker's report, or as
 * failed with the reason. A run another worker holds, or one that ended, is left alone.
 */
final class RunPluginCheck implements ShouldQueue
{
    use Queueable;

    /**
     * The seconds a worker holds a run before another may take it over.
     */
    public const int CLAIM_SECONDS = 900;

    public function __construct(public string $pluginId, public string $runId) {}

    /**
     * Runs the check when it can claim it.
     */
    public function handle(CheckoutSnapshotter $snapshotter, PluginChecker $checker): void
    {
        $run = Plugin::query()->findOrFail($this->pluginId)->checkRuns()->findOrFail($this->runId);

        foreach ($run->claimFor(self::CLAIM_SECONDS) as $claim) {
            $this->runHeld($run, $claim, $snapshotter, $checker);
        }
    }

    /**
     * Takes the snapshot and ends the held run with its one outcome.
     */
    private function runHeld(
        PluginCheckRun $run,
        string $claim,
        CheckoutSnapshotter $snapshotter,
        PluginChecker $checker,
    ): void {
        $snapshot = $snapshotter->snapshotOf($run->project_id, $run->checkout_id);

        if (! $snapshot->isCaptured()) {
            $run->failWith($claim, $snapshot->result->value);

            return;
        }

        $report = $checker->reportOn($run->release, $snapshot);

        $run->endWith($claim, $report->state, $snapshot, $report->findings, $report->coverage)
            || $run->failWith($claim, 'grant-changed');
    }
}
