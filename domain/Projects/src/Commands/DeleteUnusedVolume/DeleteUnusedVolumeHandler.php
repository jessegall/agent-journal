<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteUnusedVolume;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Models\UnusedVolume;
use Domain\Projects\Support\UnusedVolumeDeleter;
use Generator;
use Illuminate\Support\Collection;

#[Handles(DeleteUnusedVolumeCommand::class)]
final readonly class DeleteUnusedVolumeHandler extends CommandHandler
{
    public function __construct(private UnusedVolumeDeleter $deleter) {}

    /**
     * Forgets the volume and yields its removal from Docker.
     *
     * @param  UnusedVolume  $volume
     * @return Generator<int, BusMessage>
     */
    public function handle(UnusedVolume $volume): Generator
    {
        yield from $this->deleter->delete(new Collection([$volume]));
    }
}
