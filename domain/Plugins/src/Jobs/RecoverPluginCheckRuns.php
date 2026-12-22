<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Domains\Attributes\RunEvery;
use Carbon\CarbonImmutable;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sends each run whose worker's claim ran out to the queue again, so a lost worker never leaves a run running, and each
 * that waits for the files of a linked folder, so it starts once a computer is connected.
 */
#[RunEvery(1)]
final class RecoverPluginCheckRuns implements ShouldQueue
{
    use Queueable;

    /**
     * The most runs sent again in one round.
     */
    private const int RUNS_LIMIT = 50;

    /**
     * Sends the runs whose claim ran out and those that wait again.
     */
    public function handle(): void
    {
        $lost = PluginCheckRun::queryUnder(Plugin::query())
            ->where('state', CheckRunState::Running)
            ->where('claimed_until', '<', CarbonImmutable::now())
            ->limit(self::RUNS_LIMIT)
            ->get();

        $waiting = PluginCheckRun::queryUnder(Plugin::query())->waitingForFolder()
            ->oldest('updated_at')
            ->limit(self::RUNS_LIMIT)
            ->get();

        foreach ([...$lost, ...$waiting] as $run) {
            dispatch(new RunPluginCheck($run->plugin_id, $run->id));
        }
    }
}
