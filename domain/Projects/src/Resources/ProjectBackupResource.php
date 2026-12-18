<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Projects\Enums\BackupDisk;
use Domain\Projects\Models\Project;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One backup of a project's files; its location and digest are there once it was written.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectBackupResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $storageId
     * @param  string  $operationId
     * @param  Option<string>  $restoreOperationId
     * @param  string  $generation
     * @param  Option<string>  $location
     * @param  Option<string>  $digest
     * @param  Option<string>  $keyReference
     * @param  BackupDisk  $disk
     * @param  bool  $isRestoreTested
     * @param  Option<string>  $restoreFault
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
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
        public readonly Option $restoreOperationId,
        public readonly string $generation,
        public readonly Option $location,
        public readonly Option $digest,
        public readonly Option $keyReference,
        public readonly BackupDisk $disk,
        public readonly bool $isRestoreTested,
        public readonly Option $restoreFault,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $project,
    ) {}
}
