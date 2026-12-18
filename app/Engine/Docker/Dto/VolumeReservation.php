<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Docker\Exceptions\VolumeRefused;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The name and labels a new volume gets, which no other volume ever has.
 */
final class VolumeReservation extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $installationId,
        #[Ulid]
        public readonly string $volumeId,
        #[Ulid]
        public readonly string $generationId,
        public readonly VolumePurpose $purpose,
    ) {}

    /**
     * The reservation of one generation of a volume, for its purpose, under the id its owner gives the volume.
     */
    public static function of(
        string $installationId,
        string $volumeId,
        string $generationId,
        VolumePurpose $purpose,
    ): self {
        return new self($installationId, $volumeId, $generationId, $purpose);
    }

    /**
     * The volume's name in Docker.
     */
    public function name(): string
    {
        return "journal-{$this->installationId}-{$this->volumeId}-{$this->generationId}";
    }

    /**
     * The labels that say whose volume it is.
     *
     * @return array<string, string>
     */
    public function labels(): array
    {
        return [
            VolumeLabel::Installation->value => $this->installationId,
            VolumeLabel::Storage->value => $this->volumeId,
            VolumeLabel::Generation->value => $this->generationId,
            VolumeLabel::Purpose->value => $this->purpose->value,
        ];
    }

    /**
     * Refuses a volume that is not the one this reservation made, by its name and its labels.
     */
    public function assertMade(VolumeInspection $volume): void
    {
        if (! $this->isMade($volume)) {
            throw VolumeRefused::notMadeBy($volume->name);
        }
    }

    /**
     * Whether it is made.
     */
    private function isMade(VolumeInspection $volume): bool
    {
        return $volume->name === $this->name() && $volume->hasLabels($this->labels());
    }
}
