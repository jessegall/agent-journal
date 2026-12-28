<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Carbon\CarbonImmutable;
use Domain\Plugins\Commands\StartFolderSearch\StartFolderSearchCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Has each plugin look for the folders of a project where nobody set them yet: after an update that made it able to, and
 * again after a search that found nothing.
 */
#[RunEvery(5)]
final class FolderSearchStarter implements BusMessage, ShouldQueue
{
    use Queueable;

    /**
     * The hours before a plugin looks again in a project where it found nothing.
     */
    private const int HOURS_BETWEEN = 6;

    /**
     * Starts one search at a time, as each reads a whole project: the next one follows in a later round.
     */
    public function handle(CommandBus $commands): void
    {
        $lastTry = CarbonImmutable::now()->subHours(self::HOURS_BETWEEN);

        $due = ProjectPlugin::queryUnder(Plugin::query())
            ->switchedOn()
            ->whereNull('folders_set_at')
            ->with(['release', 'root'])
            ->inPartsById()
            ->first(static fn (ProjectPlugin $choice): bool => $choice->isFolderSearchDue($lastTry));

        if ($due !== null) {
            $commands->dispatch(new StartFolderSearchCommand($due->plugin_id, $due->project_id));
        }
    }
}
