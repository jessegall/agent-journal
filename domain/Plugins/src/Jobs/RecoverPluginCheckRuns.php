<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use Carbon\CarbonImmutable;
use Domain\Plugins\Commands\FailPluginCheck\FailPluginCheckCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckLine;
use Domain\Plugins\Support\ReceivedFileDisk;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sends each run whose worker's claim ran out to the queue again, so a lost worker never leaves a run running, and gives
 * each queued run what it lacks: the files of a linked folder once a machine is connected, its process, or the start of
 * that process. A run three workers in a row lost ends as failed.
 */
#[RunEvery(1)]
final class RecoverPluginCheckRuns implements ShouldQueue
{
    use Queueable;

    /**
     * The most runs of each looked at in one round.
     */
    private const int RUNS_LIMIT = 50;

    /**
     * The seconds a new run has to join the line.
     */
    private const int JOIN_SECONDS = 60;

    /**
     * Sends the runs whose claim ran out again and then those that wait for something nobody sends, and removes the files
     * of runs that ended before a worker took them.
     */
    public function handle(CheckLine $line, CommandBus $commands, ReceivedFileDisk $received): void
    {
        $runs = PluginCheckRun::queryUnder(Plugin::query())->limit(self::RUNS_LIMIT);
        $lost = $runs->clone()->heldUntilBefore(CarbonImmutable::now())->get();

        $queued = $runs->clone()
            ->waitingSince(CarbonImmutable::now()->subSeconds(self::JOIN_SECONDS))
            ->oldest('updated_at')
            ->get();

        foreach ($lost as $run) {
            self::send(self::stepFor($run), $commands);
        }

        foreach ($queued as $run) {
            $line->missingStepOf($run)->ifDefined(
                self::send(?, $commands),
            );
        }

        self::forgetFilesOfEndedRuns($received);
    }

    /**
     * Ends a run as failed that worker after worker lost.
     */
    private static function endOf(PluginCheckRun $run): FailPluginCheckCommand
    {
        return new FailPluginCheckCommand($run->plugin_id, $run->id, $run->claim, PluginCheckRun::CHECKER_FAILED);
    }

    /**
     * Sends the step to the worker, or to the line of processes.
     */
    private static function send(
        CreateJournalProcessCommand|FailPluginCheckCommand|RunPluginCheck $step,
        CommandBus $commands,
    ): void {
        match (true) {
            $step instanceof RunPluginCheck => dispatch($step),
            $step instanceof FailPluginCheckCommand => $commands->dispatch($step),
            default => $commands->dispatch($step),
        };
    }

    /**
     * Removes the files machines sent for runs that no longer wait or go on.
     */
    private static function forgetFilesOfEndedRuns(ReceivedFileDisk $received): void
    {
        $runIds = $received->runIds();
        $keptIds = PluginCheckRun::queryUnder(Plugin::query())->whereKey($runIds)->notEnded()->modelKeys();

        foreach (array_diff($runIds, $keptIds) as $runId) {
            $received->forget($runId);
        }
    }

    /**
     * The next step of a run that was lost: its end once it is given up, or else another try.
     */
    private static function stepFor(PluginCheckRun $run): FailPluginCheckCommand|RunPluginCheck
    {
        if ($run->isGivenUp()) {
            return self::endOf($run);
        }

        return new RunPluginCheck($run->plugin_id, $run->id);
    }
}
