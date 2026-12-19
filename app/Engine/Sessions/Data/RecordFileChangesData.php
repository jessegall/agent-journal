<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Data;

use App\Engine\Data\CommandData;
use App\Engine\Drivers\Data\FileChangeData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The files a run's file watcher found changed, in one report.
 */
final class RecordFileChangesData extends CommandData
{
    /**
     * @param  list<FileChangeData>  $changes
     */
    public function __construct(
        #[DataCollectionOf(FileChangeData::class)]
        public readonly array $changes,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<FileChangeData>  $changes
     * @return static
     */
    public static function new(array $changes): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
