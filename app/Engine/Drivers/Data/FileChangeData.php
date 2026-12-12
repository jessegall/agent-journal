<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Data;

use App\Engine\Drivers\Enums\FileChangeType;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

/**
 * One file a file watcher found changed: its path in the working folder, the path it moved from, what happened to it,
 * how many lines it added and removed, and its changed lines with their context.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class FileChangeData extends Data
{
    /**
     * @param  list<FileChangeItemData>  $items
     * @param  string|Optional  $movedFrom  the path the file moved from; left out for a file that did not move
     */
    public function __construct(
        public readonly string $path,
        public readonly FileChangeType $type,
        public readonly int $added,
        public readonly int $removed,
        #[DataCollectionOf(FileChangeItemData::class)]
        public readonly array $items,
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
     * @param  list<FileChangeItemData>  $items
     * @return self
     */
    public static function ofItems(
        string $path,
        FileChangeType $type,
        array $items,
        string|Optional $movedFrom = new Optional(),
    ): self {
        $added = FileChangeItemData::countOf($items, FileChangeItemData::ADDED);
        $removed = FileChangeItemData::countOf($items, FileChangeItemData::REMOVED);

        return new self($path, $type, $added, $removed, $items, $movedFrom);
    }
}
