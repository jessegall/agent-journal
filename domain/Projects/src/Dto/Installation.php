<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Enums\StoragePurpose;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * This journal's installation, whose name every Docker volume of a project carries.
 */
final class Installation extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
    ) {}

    /**
     * The installation the journal's settings name.
     */
    public static function of(InstallationId $installationId): self
    {
        return new self($installationId->value());
    }

    /**
     * The volume of this installation for a generation of a storage, used for the purpose.
     */
    public function reservationOf(string $storageId, string $generation, StoragePurpose $purpose): VolumeReservation
    {
        return VolumeReservation::of($this->id, $storageId, $generation, $purpose->value);
    }
}
