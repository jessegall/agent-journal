<?php

declare(strict_types=1);

namespace App\Drivers\Codex\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * The part a patch has for one file, with its own lines.
 */
final class CodexPatchSegment extends JournalDto
{
    private const string MOVE_HEADER = '*** Move to: ';

    /**
     * @param  string  $path
     * @param  FileChangeType  $type
     * @param  list<string>  $lines  the changed and kept lines
     * @param  Option<string>  $movedTo
     */
    public function __construct(
        public readonly string $path,
        public readonly FileChangeType $type,
        public readonly array $lines = [],
        public readonly Option $movedTo = new None(),
    ) {}

    /**
     * The part with one more line: the path it moves to, or a changed or kept line.
     */
    public function withLine(string $line): self
    {
        $header = Str::ltrim($line);

        if (str_starts_with($header, self::MOVE_HEADER)) {
            $movedTo = new Some(substr($header, strlen(self::MOVE_HEADER)));

            return new self($this->path, $this->type, $this->lines, $movedTo);
        }

        $isItem = in_array(substr($line, 0, 1), ['+', '-', ' '], true);

        if (! $isItem) {
            return $this;
        }

        return new self($this->path, $this->type, [...$this->lines, $line], $this->movedTo);
    }

    /**
     * The change this part of the patch makes.
     */
    public function change(): FileChangeData
    {
        $items = array_values(FileChangeEntryData::collect($this->lines));

        foreach ($this->movedTo as $movedTo) {
            return FileChangeData::ofEntries($movedTo, FileChangeType::Move, $items, $this->path);
        }

        return FileChangeData::ofEntries($this->path, $this->type, $items);
    }
}
