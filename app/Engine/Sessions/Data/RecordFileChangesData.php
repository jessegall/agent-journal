<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Data;

use App\Engine\Data\CommandData;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The files a run's file watcher found changed, in one report.
 */
final class RecordFileChangesData extends CommandData
{
    /**
     * @param  list<FileChangeData>  $changes
     * @param  Option<string>  $call  the driver's own id of the shell command that made them; none for a scan of the folder
     */
    public function __construct(
        #[DataCollectionOf(FileChangeData::class)]
        public readonly array $changes,
        #[Max(128)]
        public readonly Option $call = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<FileChangeData>  $changes
     * @param  string|Option<string>|null  $call
     * @return static
     */
    public static function new(array $changes, string|Option|null $call = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
