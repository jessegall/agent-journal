<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\FileChangeType;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

/**
 * One file a file watcher found changed: its path in the working folder, the path it moved from, what happened to it,
 * how many lines it added and removed, and its changed lines with their context.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class FileChangeData extends JournalData
{
    /**
     * @param  string  $path
     * @param  FileChangeType  $type
     * @param  int  $added
     * @param  int  $removed
     * @param  list<FileChangeEntryData>  $entries
     * @param  string|Optional  $movedFrom  the path the file moved from; left out for a file that did not move
     */
    public function __construct(
        public readonly string $path,
        public readonly FileChangeType $type,
        public readonly int $added,
        public readonly int $removed,
        #[DataCollectionOf(FileChangeEntryData::class)]
        public readonly array $entries,
        public readonly string|Optional $movedFrom = new Optional(),
    ) {}

    /**
     * The path the file moved from; none for a file that did not move.
     *
     * @return Option<string>
     */
    public function movedFromPath(): Option
    {
        if ($this->movedFrom instanceof Optional) {
            return None::create();
        }

        return new Some($this->movedFrom);
    }

    /**
     * The change of a file with its rows, counting the lines they add and remove.
     *
     * @param  string  $path
     * @param  FileChangeType  $type
     * @param  list<FileChangeEntryData>  $entries
     * @param  string|Optional  $movedFrom
     * @return self
     */
    public static function ofEntries(
        string $path,
        FileChangeType $type,
        array $entries,
        string|Optional $movedFrom = new Optional(),
    ): self {
        $added = FileChangeEntryData::countOf($entries, FileChangeEntryData::ADDED);
        $removed = FileChangeEntryData::countOf($entries, FileChangeEntryData::REMOVED);

        return new self(
            $path,
            $type,
            $added,
            $removed,
            $entries,
            $movedFrom,
        );
    }
}
