<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Enums\BackupDisk;
use Illuminate\Support\Carbon;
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
     * @param  string  $operationId
     * @param  string  $generation
     * @param  BackupDisk  $disk
     * @param  bool  $isRestoreTested
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $location
     * @param  Option<string>  $digest
     * @param  Option<string>  $keyReference
     * @param  Option<string>  $restoreFault
     * @param  Option<string>  $restoreOperationId
     * @param  Option<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $storageId,
        public readonly string $operationId,
        public readonly string $generation,
        public readonly BackupDisk $disk,
        public readonly bool $isRestoreTested,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $location = new None(),
        public readonly Option $digest = new None(),
        public readonly Option $keyReference = new None(),
        public readonly Option $restoreFault = new None(),
        public readonly Option $restoreOperationId = new None(),
        public readonly Option $project = new None(),
    ) {}
}
