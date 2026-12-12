<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\FileChangeData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The files a run's file watcher found changed, in one report.
 */
final class RecordFileChangesData extends JournalData
{
    /**
     * @param  list<FileChangeData>  $changes
     */
    public function __construct(
        #[DataCollectionOf(FileChangeData::class)]
        public readonly array $changes,
    ) {}
}
