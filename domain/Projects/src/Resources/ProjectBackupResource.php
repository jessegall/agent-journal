<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Projects\Enums\BackupDisk;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One backup of a project's files; its location and digest are there once it was written.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectBackupResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $storageId
     * @param  Option<string>  $location
     * @param  Option<string>  $digest
     * @param  BackupDisk  $disk
     * @param  bool  $isRestoreTested
     * @param  Option<string>  $restoreFault
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $storageId,
        public readonly Option $location,
        public readonly Option $digest,
        public readonly BackupDisk $disk,
        public readonly bool $isRestoreTested,
        public readonly Option $restoreFault,
    ) {}
}
