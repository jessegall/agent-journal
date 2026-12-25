<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Commands\InterruptQuietSubagent\InterruptQuietSubagentCommand;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Ends the work of native children that were cut off, as their driver reports no stop then. One that works on after all
 * gets a new run at its next call, and its stop still counts.
 */
#[RunEvery(5)]
final class InterruptQuietSubagents implements BusMessage, ShouldQueue
{
    /**
     * How long a child without a running tool is quiet before it counts as cut off, in minutes.
     */
    private const int QUIET_MINUTES = 20;

    /**
     * Interrupts each quiet child and ends its run. One that fails holds up none of the others.
     */
    public function handle(CommandBus $commands, DriverRunStore $runs): void
    {
        $since = now()->subMinutes(self::QUIET_MINUTES);

        foreach ($runs->findMany(DriverRunFilters::observedQuietSince($since)) as $run) {
            rescue(static function () use ($commands, $run): void {
                foreach (Agent::query()->forActorId($run->actorId)->option() as $child) {
                    $commands->dispatch(new InterruptQuietSubagentCommand($child->id));
                }

                $commands->dispatch(new EndDriverRunCommand($run->id));
            });
        }
    }
}
