<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Carbon\CarbonImmutable;
use Domain\Plugins\Commands\StartWholeRun\StartWholeRunCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Starts the check of the whole project for each plugin whose day has come. It waits for the night, and no longer than a
 * day, as a machine that is off at night would never get there.
 */
#[RunEvery(20)]
final class WholeRunStarter implements BusMessage, ShouldQueue
{
    use Queueable;

    /**
     * The hours of the night, in UTC.
     */
    private const int NIGHT_STARTS = 0;

    private const int NIGHT_ENDS = 4;

    /**
     * Starts one check at a time, as each reads a whole project: the next one follows in a later round.
     */
    public function handle(CommandBus $commands): void
    {
        $now = CarbonImmutable::now();
        $isNight = $now->hour >= self::NIGHT_STARTS && $now->hour < self::NIGHT_ENDS;
        $time = $isNight ? $now : $now->subDay();

        $due = ProjectPlugin::queryUnder(Plugin::query())
            ->switchedOn()
            ->where('created_at', '<', $time)
            ->with('root')
            ->inPartsById()
            ->first(static fn (ProjectPlugin $choice): bool => $choice->isWholeRunDue($time));

        if ($due !== null) {
            $commands->dispatch(new StartWholeRunCommand($due->plugin_id, $due->project_id));
        }
    }
}
