<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Enums\StoragePurpose;
use Illuminate\Support\Str;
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

    /**
     * The volume of this installation that holds clean copies of the repository in the storage, from which new
     * worktrees get their files. No agent sees it, and it can be made again at any moment.
     */
    public function cleanCopiesOf(string $storageId): VolumeReservation
    {
        return $this->reservationOf($storageId, $storageId, StoragePurpose::CleanCopies);
    }

    /**
     * A new volume of this installation for the purpose, under ids no other volume has.
     */
    public function newReservation(StoragePurpose $purpose): VolumeReservation
    {
        return $this->reservationOf(self::newId(), self::newId(), $purpose);
    }

    /**
     * An id nothing else has.
     */
    private static function newId(): string
    {
        return Str::lower((string) Str::ulid());
    }
}
