<?php

declare(strict_types=1);

namespace Domain\Automation\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Automation\Commands\RunAutomation\RunAutomationCommand;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\CatchUpPacer;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Runs every automation whose time has come, also one whose time came while the journal was off, and queues the work of
 * a run again when it got lost.
 */
#[RunEvery(1)]
final class StartDueAutomations implements BusMessage, ShouldQueue
{
    /**
     * The most automations one minute starts; the rest follow in the next.
     */
    private const int START_LIMIT = 50;

    /**
     * How long a run may wait for its work, in minutes, before the queue has given up on it and it is queued again.
     */
    private const int LOST_AFTER_MINUTES = 10;

    /**
     * Starts one round, the earliest first. One that cannot start holds up none of the others.
     */
    public function handle(CommandBus $commands, Dispatcher $jobs, CatchUpPacer $pacer): void
    {
        $most = $pacer->most();

        foreach (Automation::query()->due(now())->oldest('next_at')->limit(self::START_LIMIT)->get() as $automation) {
            $command = new RunAutomationCommand($automation->id, $automation->pickedTime($most));

            rescue(static fn () => $commands->dispatch($command));
        }

        $lostSince = now()->subMinutes(self::LOST_AFTER_MINUTES);

        foreach (AutomationRun::query()->waitingSince($lostSince)->oldest('id')->limit(self::START_LIMIT)->get() as $run) {
            $jobs->dispatch(new PerformAutomationRun($run->id));
        }
    }
}
