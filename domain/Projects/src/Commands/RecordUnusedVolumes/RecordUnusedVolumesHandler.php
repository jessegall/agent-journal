<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RecordUnusedVolumes;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Projects\Events\UnusedVolumesRecorded;
use Domain\Projects\Jobs\MeasureUnusedVolumes;
use Domain\Projects\Jobs\RemakeableVolumeCleanup;
use Domain\Projects\Models\UnusedVolume;
use Generator;

#[Handles(RecordUnusedVolumesCommand::class)]
final readonly class RecordUnusedVolumesHandler extends CommandHandler
{
    /**
     * Writes down each volume that needs a look and forgets the others.
     *
     * @param  RecordUnusedVolumesData  $data
     * @return Generator<int, BusMessage>
     */
    public function handle(RecordUnusedVolumesData $data): Generator
    {
        $names = array_column($data->volumes, 'name');

        UnusedVolume::forgetAllBut($names);

        foreach ($data->volumes as $volume) {
            UnusedVolume::createOrUpdate($volume);
        }

        yield new UnusedVolumesRecorded();

        yield new RemakeableVolumeCleanup();

        yield new MeasureUnusedVolumes();
    }
}
