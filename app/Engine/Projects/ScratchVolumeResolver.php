<?php

declare(strict_types=1);

namespace App\Engine\Projects;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Settings\Contracts\InstallationId;

/**
 * Gives the lasting volume behind an actor's scratch folder, making it in the agents' Docker the first time.
 */
final readonly class ScratchVolumeResolver
{
    public function __construct(
        private DockerService $docker,
        private InstallationId $installation,
    ) {}

    /**
     * The name of the actor's scratch volume, made when it is missing; called twice, the same volume.
     */
    public function volumeOf(string $actorId): string
    {
        $record = ScratchVolume::of($actorId);

        StorageFormat::assertKnown($record->format);

        $reservation = $record->reservation($this->installation->value());
        $volume = $this->docker->ensureVolume($reservation);

        $reservation->assertMade($volume);

        return $volume->name;
    }
}
