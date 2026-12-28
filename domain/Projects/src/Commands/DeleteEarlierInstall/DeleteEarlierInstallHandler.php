<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteEarlierInstall;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Models\UnusedVolume;
use Domain\Projects\Support\UnusedVolumeDeleter;
use Generator;

#[Handles(DeleteEarlierInstallCommand::class)]
final readonly class DeleteEarlierInstallHandler extends CommandHandler
{
    public function __construct(private UnusedVolumeDeleter $deleter) {}

    /**
     * Forgets every volume of the install, and yields the removal of each from Docker.
     *
     * @param  UnusedVolume  $volume
     * @return Generator<int, BusMessage>
     */
    public function handle(UnusedVolume $volume): Generator
    {
        yield from $this->deleter->delete(UnusedVolume::query()->forSameInstall($volume)->inPartsById());
    }
}
