<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The files of one side of a transfer as its list script printed them: its commit, its files by path, what cannot be
 * sent and the files of the base commit when that side holds it.
 */
final class ListedFolder extends JournalDto
{
    private const string NO_COMMIT = 'none';

    private const string BASE_LINE = 'base';

    /**
     * What every line about the base commit starts with, also the one that says it is missing.
     */
    private const string BASE_LINES = '/^'.self::BASE_LINE.'(-missing)?\t/';

    /**
     * @param  Option<string>  $head
     * @param  array<string, ListedFile>  $files
     * @param  list<string>  $unsupported
     * @param  Option<array<string, ListedFile>>  $base
     * @param  string  $digest
     */
    public function __construct(
        public readonly Option $head,
        public readonly array $files,
        public readonly array $unsupported,
        public readonly Option $base,
        public readonly string $digest,
    ) {}

    /**
     * The list the script printed, one entry a line with its fields split by tabs. Its digest leaves out the lines of the
     * base commit, so the same files have the same digest whether or not they were compared with one.
     */
    public static function fromPrinted(string $printed): self
    {
        $text = trim($printed);
        $lines = explode("\n", $text);
        $entries = array_map(self::fieldsOf(...), $lines);
        $current = preg_grep(self::BASE_LINES, $lines, PREG_GREP_INVERT) ?: [];
        $digest = hash('sha256', implode("\n", $current));

        return self::fromEntries($entries, $digest);
    }

    /**
     * The listing the entries describe, with the digest of the printed list.
     *
     * @param  list<list<string>>  $entries
     * @param  string  $digest
     * @return self
     */
    private static function fromEntries(array $entries, string $digest): self
    {
        $head = self::headIn($entries);
        $files = self::filesIn($entries);
        $unsupported = self::unsupportedIn($entries);
        $base = self::baseIn($entries);

        return new self($head, $files, $unsupported, $base, $digest);
    }

    /**
     * A side that holds no files and no commit, such as a project with no files on the journal yet.
     */
    public static function empty(): self
    {
        return self::fromPrinted("head\t".self::NO_COMMIT);
    }

    /**
     * Each path with the mode and contents id of its file in this listing, or none for a file it does not hold, as lines
     * split by tabs.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    public function expectedLinesFor(array $paths): array
    {
        $lines = [];

        foreach ($paths as $path) {
            $identity = array_key_exists($path, $this->files) ? $this->files[$path]->identity() : 'none';

            $lines[] = implode("\t", ['expect', $path, $identity]);
        }

        return $lines;
    }

    /**
     * The fields of one printed line.
     *
     * @param  string  $line
     * @return list<string>
     */
    private static function fieldsOf(string $line): array
    {
        return explode("\t", $line);
    }

    /**
     * Whether the entry is of the type and holds as many fields as that type has.
     *
     * @param  list<string>  $entry
     * @param  string  $type
     * @param  int  $fieldCount
     * @return bool
     */
    private static function isEntryOf(array $entry, string $type, int $fieldCount): bool
    {
        return $entry[0] === $type && count($entry) === $fieldCount;
    }

    /**
     * The commit the side stands on, none for a folder without one.
     *
     * @param  list<list<string>>  $entries
     * @return Option<string>
     */
    private static function headIn(array $entries): Option
    {
        foreach ($entries as $entry) {
            if (self::isEntryOf($entry, 'head', 2)) {
                return Option::fromValue($entry[1])->filterNot(self::isNoCommit(...));
            }
        }

        return None::create();
    }

    /**
     * Whether a printed commit says there is none.
     */
    private static function isNoCommit(string $commit): bool
    {
        return $commit === self::NO_COMMIT;
    }

    /**
     * The side's files by path.
     *
     * @param  list<list<string>>  $entries
     * @return array<string, ListedFile>
     */
    private static function filesIn(array $entries): array
    {
        $files = [];

        foreach ($entries as $entry) {
            if (self::isEntryOf($entry, 'file', 6)) {
                $files[$entry[5]] = ListedFile::of($entry[2], $entry[3], (int) $entry[4], $entry[1] === 'tracked');
            }
        }

        return $files;
    }

    /**
     * The paths a transfer cannot carry, such as a pipe.
     *
     * @param  list<list<string>>  $entries
     * @return list<string>
     */
    private static function unsupportedIn(array $entries): array
    {
        $paths = [];

        foreach ($entries as $entry) {
            if (self::isEntryOf($entry, 'unsupported', 2)) {
                $paths[] = $entry[1];
            }
        }

        return $paths;
    }

    /**
     * The files of the base commit by path, or none when the side does not hold it or was not requested.
     *
     * @param  list<list<string>>  $entries
     * @return Option<array<string, ListedFile>>
     */
    private static function baseIn(array $entries): Option
    {
        $files = [];

        foreach ($entries as $entry) {
            if (self::isEntryOf($entry, self::BASE_LINE, 4)) {
                $files[$entry[3]] = ListedFile::of($entry[1], $entry[2], 0, true);
            }
        }

        if ($files === []) {
            return None::create();
        }

        return new Some($files);
    }
}
