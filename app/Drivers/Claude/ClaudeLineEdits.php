<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\JsonLine;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;

/**
 * The files a shell line changed, as Claude lists them in its finished hook call: the first few with the lines that
 * differ, the rest by name alone.
 */
final readonly class ClaudeLineEdits
{
    /**
     * Where the list stands in the hook.
     */
    private const array EDITS = ['tool_response', 'bashEditDiff'];

    /**
     * The field that holds the files with their lines.
     */
    private const string FILES = 'files';

    /**
     * The field of such a file that names it.
     */
    private const string FILE_PATH = 'filePath';

    /**
     * The field of such a file that holds the parts that differ.
     */
    private const string HUNKS = 'hunks';

    /**
     * The field of a part that holds its lines.
     */
    private const string LINES = 'lines';

    /**
     * The fields with the names of all changed files, of those that were made and of those that were deleted.
     */
    private const string CHANGED = 'changedFiles';

    private const string CREATED = 'createdFiles';

    private const string DELETED = 'deletedFiles';

    private function __construct(private JsonLine $line) {}

    /**
     * The list the hook payload brings.
     *
     * @param  array<string, mixed>  $payload
     * @return self
     */
    public static function of(array $payload): self
    {
        return new self(JsonLine::fromArray($payload));
    }

    /**
     * What changed in each file; none for a line that changed nothing Claude saw.
     *
     * @return list<FileChangeData>
     */
    public function changes(): array
    {
        $entries = $this->entriesByPath();
        $named = array_fill_keys($this->line->texts(...[...self::EDITS, self::CHANGED]), []);
        $changes = [];

        foreach ([...$named, ...$entries] as $path => $entriesOfFile) {
            $changes[] = FileChangeData::ofEntries($path, $this->typeOf($path), $entriesOfFile);
        }

        return $changes;
    }

    /**
     * The lines that differ, by the path of their file.
     *
     * @return array<string, list<FileChangeEntryData>>
     */
    private function entriesByPath(): array
    {
        $entries = [];

        foreach ($this->line->entries(...[...self::EDITS, self::FILES]) as $file) {
            foreach ($file->text(self::FILE_PATH) as $path) {
                $entries[$path] = self::entriesOf($file);
            }
        }

        return $entries;
    }

    /**
     * The lines of one file that differ, with those around them.
     *
     * @param  JsonLine  $file
     * @return list<FileChangeEntryData>
     */
    private static function entriesOf(JsonLine $file): array
    {
        $lines = [];

        foreach ($file->entries(self::HUNKS) as $hunk) {
            $lines = [...$lines, ...$hunk->texts(self::LINES)];
        }

        return array_values(FileChangeEntryData::collect($lines));
    }

    /**
     * What happened to the file.
     */
    private function typeOf(string $path): FileChangeType
    {
        return match (true) {
            $this->isListed($path, self::CREATED) => FileChangeType::Create,
            $this->isListed($path, self::DELETED) => FileChangeType::Delete,
            default => FileChangeType::Update,
        };
    }

    /**
     * Whether the file stands in that list of the answer.
     */
    private function isListed(string $path, string $list): bool
    {
        return in_array($path, $this->line->texts(...[...self::EDITS, $list]), true);
    }
}
