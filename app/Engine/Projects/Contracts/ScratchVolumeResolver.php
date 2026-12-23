<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Projects\Resources\ScratchVolumeResource;

/**
 * Gives the lasting volumes behind an actor's scratch folder and temporary folder, making each in the agents' Docker the
 * first time.
 */
interface ScratchVolumeResolver
{
    /**
     * The name of the actor's scratch volume, made when it is missing; called twice, the same volume.
     */
    public function volumeOf(string $actorId): string;

    /**
     * The name of the volume behind the actor's temporary folder, made when it is missing; called twice, the same volume.
     */
    public function temporaryVolumeOf(string $actorId): string;

    /**
     * The name and labels of the scratch volume in the agents' Docker.
     */
    public function reservationOf(ScratchVolumeResource $scratch): VolumeReservation;
}
