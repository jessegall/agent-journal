<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Resources\ProjectStorageResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a check found of one storage.
 */
final class StorageInspectionData extends JournalData
{
    /**
     * @param  string  $storageId
     * @param  string  $generation  the generation of the place the inspection looked at
     * @param  ProjectStorageStatus  $status
     * @param  Option<int>  $freeBytes
     * @param  Option<int>  $totalBytes
     * @param  Option<string>  $note  why the storage stands as it does; none with nothing to say
     * @param  Option<string>  $identity  the device and inode the folder had; none when they were not read
     */
    public function __construct(
        #[Ulid]
        public readonly string $storageId,
        public readonly string $generation,
        public readonly ProjectStorageStatus $status,
        public readonly Option $freeBytes,
        public readonly Option $totalBytes,
        public readonly Option $note,
        public readonly Option $identity = new None(),
    ) {}

    /**
     * The inspection of a storage that stands so, on a disk with the space, none when it was not measured, and why in words.
     *
     * @param  ProjectStorageResource  $storage
     * @param  ProjectStorageStatus  $status
     * @param  Option<DiskSpace>  $space
     * @param  Option<string>  $note
     * @return self
     */
    public static function of(
        ProjectStorageResource $storage,
        ProjectStorageStatus $status,
        Option $space,
        Option $note = new None(),
    ): self {
        $freeBytes = $space->map(static fn (DiskSpace $disk): int => $disk->freeBytes);
        $totalBytes = $space->map(static fn (DiskSpace $disk): int => $disk->totalBytes);

        return new self(
            $storage->id,
            $storage->generation,
            $status,
            $freeBytes,
            $totalBytes,
            $note,
        );
    }

    /**
     * The same inspection, with the device and inode the folder had when the inspection read them.
     *
     * @param  Option<string>  $identity
     * @return self
     */
    public function withIdentity(Option $identity): self
    {
        return clone ($this, ['identity' => $identity]);
    }
}
