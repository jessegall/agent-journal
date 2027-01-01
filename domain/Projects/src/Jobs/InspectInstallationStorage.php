<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Projects\Support\UnusedVolumeFinder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Looks for the volumes of the installation that need a look and records them. It deletes nothing.
 */
#[RunEvery(30)]
#[Queue('long'), Connection('long')]
final class InspectInstallationStorage implements BusMessage, ShouldQueue
{
    public int $tries = 1;

    /**
     * Records the volumes the finder gives.
     */
    public function handle(UnusedVolumeFinder $finder, CommandBus $commands): void
    {
        $data = RecordUnusedVolumesData::new($finder->find());

        $commands->dispatch(new RecordUnusedVolumesCommand($data));
    }
}
