<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Contracts\DockerService;
use Domain\Projects\Commands\RecordVolumeSizes\RecordVolumeSizesCommand;
use Domain\Projects\Data\RecordVolumeSizesData;
use Domain\Projects\Models\UnusedVolume;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Measures the volumes of earlier installs that have no size yet. Docker measures all volumes at once, which may take
 * minutes on a full disk, so it is asked only while one is missing.
 */
#[Queue('long'), Connection('long')]
final class MeasureUnusedVolumes implements BusMessage, ShouldQueue
{
    public int $tries = 1;

    public int $timeout = 900;

    /**
     * Records the size of each volume Docker measured.
     */
    public function handle(DockerService $docker, CommandBus $commands): void
    {
        if (UnusedVolume::query()->withoutSize()->doesntExist()) {
            return;
        }

        $data = RecordVolumeSizesData::new($docker->volumeSizes());

        $commands->dispatch(new RecordVolumeSizesCommand($data));
    }
}
