<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Carbon\CarbonImmutable;
use Domain\Plugins\Commands\MakeDashboard\MakeDashboardCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Makes each dashboard whose plugin wants a new one after so many minutes, and one that a stopped worker left behind.
 */
#[RunEvery(5)]
final class StartDueDashboards implements BusMessage, ShouldQueue
{
    use Queueable;

    /**
     * Has each dashboard that is due made anew.
     */
    public function handle(CommandBus $commands): void
    {
        $now = CarbonImmutable::now();

        $choices = ProjectPlugin::queryUnder(Plugin::query())
            ->switchedOn()
            ->with(['release', 'dashboard'])
            ->inPartsById()
            ->filter(static fn (ProjectPlugin $choice): bool => $choice->isDashboardDue($now));

        foreach ($choices as $choice) {
            $commands->dispatch(new MakeDashboardCommand($choice->plugin_id, $choice->id));
        }
    }
}
