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

/**
 * Gives the lasting volume behind an actor's scratch folder, making it in the agents' Docker the first time.
 */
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

        $reservation = $this->reservationOf($scratch);
        $volume = $this->docker->ensureVolume($reservation);

        $reservation->assertMade($volume);

        return $volume->name;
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
}
