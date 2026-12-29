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
use Override;
use Illuminate\Container\Attributes\Scoped;

/**
 * Gives the lasting volumes behind an actor's scratch folder and temporary folder, making each in the agents' Docker the
 * first time.
 */
#[Scoped]
final readonly class ScratchVolumeResolver implements Contracts\ScratchVolumeResolver
{
    public function __construct(
        private DockerService $docker,
        private InstallationId $installation,
        private CommandBus $commands,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function volumeOf(string $actorId): string
    {
        $scratch = $this->commands->dispatch(new ReserveScratchVolumeCommand($actorId));

        StorageFormat::assertKnown($scratch->format);

        return $this->madeVolumeOf($this->reservationOf($scratch));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function temporaryVolumeOf(string $actorId): string
    {
        $installationId = $this->installation->value();

        return $this->madeVolumeOf(
            VolumeReservation::of($installationId, $actorId, $actorId, VolumePurpose::Temporary->value),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reservationOf(ScratchVolumeResource $scratch): VolumeReservation
    {
        return VolumeReservation::of(
            $this->installation->value(),
            $scratch->id,
            $scratch->generation,
            VolumePurpose::Scratch->value,
        );
    }

    /**
     * The name of the volume of the reservation, made when it is missing.
     */
    private function madeVolumeOf(VolumeReservation $reservation): string
    {
        $volume = $this->docker->ensureVolume($reservation);

        $reservation->assertMade($volume);

        return $volume->name;
    }
}
