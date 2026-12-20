<?php

declare(strict_types=1);

namespace App\Engine\Projects\Commands\ReserveScratchVolume;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Projects\Resources\ScratchVolumeResource;

/**
 * Gives back the scratch volume of an actor, recorded the first time it is needed.
 *
 * @extends Command<ScratchVolumeResource>
 */
#[SerializedBy(ScratchVolume::class)]
final readonly class ReserveScratchVolumeCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
