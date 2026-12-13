<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Projects\Support\UnusedVolumeFinder;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Looks for the volumes of the installation that need a look and records them. It deletes nothing.
 */
final class InspectInstallationStorage implements BusMessage, ShouldQueue
{
    public int $tries = 1;

    /**
     * Records the volumes the finder gives.
     */
    public function handle(UnusedVolumeFinder $finder, CommandBus $commands): void
    {
        $data = RecordUnusedVolumesData::from(['volumes' => $finder->find()]);

        $commands->dispatch(new RecordUnusedVolumesCommand($data));
    }
}
