<?php

declare(strict_types=1);

namespace App\Engine\Projects;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Projects\Commands\ReserveScratchVolume\ReserveScratchVolumeCommand;
use App\Engine\Projects\Resources\ScratchVolumeResource;
use App\Engine\Settings\Contracts\InstallationId;

/**
 * Gives the lasting volume behind an actor's scratch folder, making it in the agents' Docker the first time.
 */
final readonly class ScratchVolumeResolver
{
    public function __construct(
        private DockerService $docker,
        private InstallationId $installation,
        private CommandBus $commands,
    ) {}

    /**
     * The name of the actor's scratch volume, made when it is missing; called twice, the same volume.
     */
    public function volumeOf(string $actorId): string
    {
        $scratch = $this->commands->dispatch(new ReserveScratchVolumeCommand($actorId));

        StorageFormat::assertKnown($scratch->format);

        $reservation = $this->reservationOf($scratch);
        $volume = $this->docker->ensureVolume($reservation);

        $reservation->assertMade($volume);

        return $volume->name;
    }

    /**
     * The name and labels of the scratch volume in the agents' Docker.
     */
    public function reservationOf(ScratchVolumeResource $scratch): VolumeReservation
    {
        return VolumeReservation::of(
            $this->installation->value(),
            $scratch->id,
            $scratch->generation,
            VolumePurpose::Scratch->value,
        );
    }
}
