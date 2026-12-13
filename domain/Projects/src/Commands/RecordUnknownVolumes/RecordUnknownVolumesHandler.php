<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RecordUnknownVolumes;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Data\RecordUnknownVolumesData;
use Domain\Projects\Events\UnknownVolumesRecorded;
use Domain\Projects\Models\UnknownVolume;
use Generator;

#[Handles(RecordUnknownVolumesCommand::class)]
final readonly class RecordUnknownVolumesHandler extends CommandHandler
{
    /**
     * Writes down each volume that needs a look and forgets the others.
     *
     * @return Generator<int, BusMessage>
     */
    public function handle(RecordUnknownVolumesData $data): Generator
    {
        $names = array_column($data->volumes, 'name');

        UnknownVolume::forgetAllBut($names);

        foreach ($data->volumes as $volume) {
            UnknownVolume::createOrUpdate($volume);
        }

        yield new UnknownVolumesRecorded();
    }
}
