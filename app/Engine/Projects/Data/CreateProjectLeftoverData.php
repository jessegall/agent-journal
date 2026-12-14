<?php

declare(strict_types=1);

namespace App\Engine\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Docker\Data\VolumeInspectionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What is left of a project once it is deleted: the name and number it had, its backups, and the volumes and folder access
 * still to clean up.
 */
final class CreateProjectLeftoverData extends JournalData
{
    /**
     * @param  string  $projectName
     * @param  int  $projectNumber
     * @param  list<LeftoverBackupData>  $backups
     * @param  list<VolumeInspectionData>  $volumes
     * @param  list<string>  $folderGrants
     */
    public function __construct(
        #[Filled]
        public readonly string $projectName,
        public readonly int $projectNumber,
        #[Present]
        #[DataCollectionOf(LeftoverBackupData::class)]
        public readonly array $backups,
        #[Present]
        #[DataCollectionOf(VolumeInspectionData::class)]
        public readonly array $volumes,
        #[Present]
        public readonly array $folderGrants,
    ) {}
}
