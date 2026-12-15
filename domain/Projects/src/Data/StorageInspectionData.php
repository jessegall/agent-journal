<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Docker\Dtos\DiskSpace;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Models\ProjectStorage;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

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
     * @param  string  $note
     * @param  string  $identity
     */
    public function __construct(
        #[Ulid]
        public readonly string $storageId,
        public readonly string $generation,
        public readonly ProjectStorageStatus $status,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $freeBytes,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $totalBytes,
        #[Present]
        public readonly string $note = '',
        #[Present]
        public readonly string $identity = '',
    ) {}

    /**
     * The inspection of a storage that stands so, on a disk with the space, none when it was not measured, and why in words.
     *
     * @param  ProjectStorage  $storage
     * @param  ProjectStorageStatus  $status
     * @param  Option<DiskSpace>  $space
     * @param  string  $note
     * @return self
     */
    public static function of(ProjectStorage $storage, ProjectStorageStatus $status, Option $space, string $note = ''): self
    {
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
     * The same inspection, with the device and inode the folder had.
     */
    public function withIdentity(string $identity): self
    {
        return clone ($this, ['identity' => $identity]);
    }
}
