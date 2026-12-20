<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\VolumeReservation;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Enums\StorageType;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;

/**
 * Where a project's files lie: a folder on the server or a volume, by its path or name.
 */
final class CreateProjectStorageData extends JournalDto
{
    /**
     * @param  StorageType  $type
     * @param  string  $location
     * @param  StoragePurpose|Optional  $purpose
     * @param  string|Optional  $id  the id the name of a new volume holds
     * @param  string|Optional  $generation  the generation the name of a new volume holds
     */
    public function __construct(
        public readonly StorageType $type,
        public readonly string $location,
        public readonly StoragePurpose|Optional $purpose = new Optional(),
        #[Ulid]
        public readonly string|Optional $id = new Optional(),
        public readonly string|Optional $generation = new Optional(),
    ) {}

    /**
     * The values of a folder at the location.
     */
    public static function ofFolder(string $location): self
    {
        return new self(StorageType::Folder, $location);
    }

    /**
     * The values of the volume the reservation names.
     */
    public static function ofVolume(VolumeReservation $volume): self
    {
        $purpose = StoragePurpose::from($volume->purpose);

        return new self(StorageType::Volume, $volume->name(), $purpose, $volume->volumeId, $volume->generationId);
    }
}
