<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\MessageKeyFilter;
use App\Engine\Shell\Classifying\Contracts\CommandClassifier;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Parsing\Dto\Argument;
use App\Engine\Shell\Parsing\Dto\CommandSegment;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use Domain\Chat\Data\ChatSearchData;
use Domain\Chat\Data\ChatSearchHitData;
use Domain\Chat\Enums\SearchScope;

/**
 * Reads the search and results of a shell call that ran one search.
 */
final readonly class ShellSearchReader
{
    /**
     * Programs that find text or file names.
     */
    private const array PROGRAMS = ['rg', 'grep', 'find'];

    /**
     * Options that take a separate value before the search pattern.
     */
    private const array VALUE_OPTIONS = [
        '-g', '--glob', '--iglob', '-t', '--type', '-T', '--type-not', '-m', '--max-count',
        '-A', '-B', '-C', '--after-context', '--before-context', '--context', '--max-depth',
        '--exclude', '--include', '--exclude-dir', '--sort', '--sortr',
    ];

    /**
     * Options that name the search pattern.
     */
    private const array PATTERN_OPTIONS = ['-e', '--regexp', '-name', '-iname', '-path', '-ipath'];

    public function __construct(
        private ShellLineReader $lines,
        private CommandClassifier $classifier,
        private MarkPreviewFilter $previews,
    ) {}

    /**
     * The shell's search results as returned, omitting calls whose output cannot be attributed to one search.
     *
     * @param  string  $command
     * @param  string  $output
     * @param  Option<string>  $folder
     * @return Option<ChatSearchData>
     */
    public function read(string $command, string $output, Option $folder = new None()): Option
    {
        $line = $this->lines->read($command, ShellDialect::Bash);
        $searches = array_filter($line->segments, self::isSearch(...));

        if (count($searches) !== 1) {
            return new None();
        }

        $classification = $this->classifier->classify($line);

        if (! $classification->isKnown() || $classification->actions() !== [Action::Read]) {
            return new None();
        }

        $segment = reset($searches);
        $program = basename($segment->programName()->get());
        $arguments = array_map(static fn (Argument $argument): string => $argument->literal()->getOrElse(''), $segment->arguments);
        $scope = self::scopeOf($program, $arguments);
        $words = self::wordsOf($program, $arguments);

        if ($words === '' || ! MessageKeyFilter::allows($words)) {
            return new None();
        }

        $position = array_search($words, $arguments, true);
        $operands = $position === false ? [] : array_slice($arguments, $position + 1);
        $file = count($operands) === 1 ? Option::fromValue($operands[0]) : new None();

        return new Some($this->fromOutput($scope, $words, $output, $folder, $file));
    }

    /**
     * The results of a tool that prints the matching files and lines.
     *
     * @param  SearchScope  $scope
     * @param  string  $words
     * @param  string  $output
     * @param  Option<string>  $folder
     * @param  Option<string>  $file
     * @return ChatSearchData
     */
    public function fromOutput(
        SearchScope $scope,
        string $words,
        string $output,
        Option $folder = new None(),
        Option $file = new None(),
    ): ChatSearchData {
        $hits = $this->hitsOf($scope, $output, $folder, $file);

        return ChatSearchData::of($scope, $words, $hits);
    }

    /**
     * Whether the segment runs a program that searches.
     */
    private static function isSearch(CommandSegment $segment): bool
    {
        $program = basename($segment->programName()->getOrElse(''));

        return in_array($program, self::PROGRAMS, true);
    }

    /**
     * Whether the search returns file names or matching lines.
     *
     * @param  list<string>  $arguments
     * @return SearchScope
     */
    private static function scopeOf(string $program, array $arguments): SearchScope
    {
        $files = $program === 'find' || array_intersect(['--files', '-l', '--files-with-matches'], $arguments) !== [];

        return $files ? SearchScope::Files : SearchScope::Code;
    }

    /**
     * The pattern the program was given, or the paths of a search with no pattern.
     *
     * @param  list<string>  $arguments
     * @return string
     */
    private static function wordsOf(string $program, array $arguments): string
    {
        $paths = [];
        $isFiles = in_array('--files', $arguments, true);
        $count = count($arguments);

        for ($index = 0; $index < $count; $index++) {
            $word = $arguments[$index];

            if (in_array($word, self::PATTERN_OPTIONS, true)) {
                return $arguments[$index + 1] ?? '';
            }

            if (preg_match('/^(?:--regexp=|-e)(.+)$/', $word, $match) === 1) {
                return $match[1];
            }

            if ($isFiles && in_array($word, ['-g', '--glob', '--iglob'], true)) {
                return $arguments[$index + 1] ?? '';
            }

            if (in_array($word, self::VALUE_OPTIONS, true)) {
                $index++;

                continue;
            }

            if ($word === '--') {
                return implode(' ', array_slice($arguments, $index + 1));
            }

            if (str_starts_with($word, '-')) {
                continue;
            }

            if ($program !== 'find' && ! $isFiles) {
                return $word;
            }

            $paths[] = $word;
        }

        return implode(' ', $paths) ?: '.';
    }

    /**
     * The file or code matches in the tool's output, in their original order.
     *
     * @param  SearchScope  $scope
     * @param  string  $output
     * @param  Option<string>  $folder
     * @param  Option<string>  $file  the file searched when the tool did not print its name
     * @return list<ChatSearchHitData>
     */
    private function hitsOf(SearchScope $scope, string $output, Option $folder, Option $file): array
    {
        $hasShellHeader = str_starts_with($output, 'Chunk ID:');

        if ($hasShellHeader) {
            $sections = preg_split('/\n(?:Final output|Output):[ \t]*\n/', $output, 2);
            $output = $sections[1] ?? '';
        }

        $hits = [];

        foreach (explode("\n", $output) as $line) {
            $line = trim($line);

            if ($line === '' || $line === '--' || ! MessageKeyFilter::allows($line)) {
                continue;
            }

            $hits[] = $this->hitOf($scope, $line, $folder, $file);
        }

        return $hits;
    }

    /**
     * The path, line number and excerpt one shell result exposes.
     *
     * @param  SearchScope  $scope
     * @param  string  $line
     * @param  Option<string>  $folder
     * @param  Option<string>  $file
     * @return ChatSearchHitData
     */
    private function hitOf(SearchScope $scope, string $line, Option $folder, Option $file): ChatSearchHitData
    {
        if ($scope->is(SearchScope::Files)) {
            return ChatSearchHitData::ofFile($line, folder: $folder);
        }

        if (preg_match('/^(.+?):(\d+):(.*)$/', $line, $match) === 1) {
            $number = new Some((int) $match[2]);
            $excerpt = Option::fromValue(trim($match[3]))->map($this->previews->subject(...));

            return ChatSearchHitData::ofFile($match[1], $number, $excerpt, $folder);
        }

        foreach ($file as $path) {
            if (preg_match('/^(\d+):(.*)$/', $line, $match) === 1) {
                $number = new Some((int) $match[1]);
                $excerpt = Option::fromValue(trim($match[2]))->map($this->previews->subject(...));

                return ChatSearchHitData::ofFile($path, $number, $excerpt, $folder);
            }
        }

        foreach ($file as $path) {
            $excerpt = Option::fromValue($line)->map($this->previews->subject(...));

            return ChatSearchHitData::ofFile($path, excerpt: $excerpt, folder: $folder);
        }

        $parts = explode(':', $line, 2);
        $excerpt = Option::fromArraysValue($parts, 1)->map($this->previews->subject(...));

        return ChatSearchHitData::ofFile($parts[0], excerpt: $excerpt, folder: $folder);
    }
}
