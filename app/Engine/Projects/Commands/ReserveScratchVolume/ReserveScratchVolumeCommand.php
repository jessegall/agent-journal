<?php

declare(strict_types=1);

namespace App\Engine\Projects\Commands\ReserveScratchVolume;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\SerializedCommand;
use App\Engine\Projects\Resources\ScratchVolumeResource;
use Override;

/**
 * Gives back the scratch volume of an actor, recorded the first time it is needed.
 *
 * @extends Command<ScratchVolumeResource>
 */
final readonly class ReserveScratchVolumeCommand extends Command implements SerializedCommand
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function lockName(): string
    {
        return 'scratch-volumes';
    }
}
