<?php

declare(strict_types=1);

namespace App\Engine\Projects\Commands\ReserveScratchVolume;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Projects\Models\ScratchVolume;

#[Handles(ReserveScratchVolumeCommand::class)]
final readonly class ReserveScratchVolumeHandler extends CommandHandler
{
    /**
     * The actor's scratch volume, created when it has none.
     */
    public function handle(Actor $actor): ScratchVolume
    {
        return ScratchVolume::query()
            ->forActor($actor)
            ->option()
            ->getOrCall(static fn (): ScratchVolume => ScratchVolume::create($actor));
    }
}
