<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A file a run changed, as its file watcher reported it, with the native child that changed it.
 */
final class CreateDriverRunFileChangeData extends JournalDto
{
    /**
     * @param  string  $path
     * @param  Option<string>  $movedFrom  the path the file moved from; none for a file that did not move
     * @param  FileChangeType  $type
     * @param  int  $added
     * @param  int  $removed
     * @param  list<FileChangeEntryData>  $entries
     * @param  Option<string>  $nativeSubagentKey  the key of the native child; none for the agent itself, or when unknown
     */
    public function __construct(
        public readonly string $path,
        public readonly Option $movedFrom,
        public readonly FileChangeType $type,
        public readonly int $added,
        public readonly int $removed,
        public readonly array $entries,
        public readonly Option $nativeSubagentKey,
    ) {}

    /**
     * The change of the file watcher, made by the native child.
     *
     * @param  FileChangeData  $change
     * @param  Option<string>  $nativeSubagentKey
     * @return self
     */
    public static function of(FileChangeData $change, Option $nativeSubagentKey = new None()): self
    {
        return new self(
            $change->path,
            $change->movedFromPath(),
            $change->type,
            $change->added,
            $change->removed,
            $change->entries,
            $nativeSubagentKey,
        );
    }
}
