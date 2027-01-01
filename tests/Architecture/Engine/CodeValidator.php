<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use Override;
use Tests\Support\ScanCache\CodeDependentScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\FileScan;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * One architecture rule: the tester hands it each file's parsed tree once, it keeps the facts it needs from that file,
 * and once every file was walked it judges them together. It never parses, reflects or reads code itself; the parsed
 * file carries the tree and those facts.
 *
 * @template TFact
 *
 * @implements FileScan<TFact>
 */
abstract readonly class CodeValidator implements CodeDependentScan, FileScan
{
    /**
     * The names of the files this rule reads under its folders, as patterns of a file's base name: a rule of shell
     * scripts gives ['*.sh'], one of Dockerfiles ['Dockerfile', '*.Dockerfile']. A file named in paths() is read whatever
     * its name.
     *
     * @return non-empty-list<string>
     */
    public function fileNames(): array
    {
        return ['*.php'];
    }

    /**
     * The folders and files whose files this rule reads, as absolute paths.
     *
     * @return list<string>
     */
    public function paths(): array
    {
        return [base_path('app'), ...self::domainCode()];
    }

    /**
     * The folders and files a rule with tests of its own reads beside paths() and the project's tests, as absolute
     * paths. The walk hands it their facts; asking for any other file fails.
     *
     * @return list<string>
     */
    public function alsoReads(): array
    {
        return [];
    }

    /**
     * The src folder of every domain: what a rule names in paths() beside app.
     *
     * @return list<string>
     */
    protected static function domainCode(): array
    {
        return DomainFileReader::domainCode();
    }

    /**
     * The folder of that path inside every domain that has one, such as domain/<Name>/resources/js for 'resources/js'.
     *
     * @param  string  $inside
     * @return list<string>
     */
    protected static function domainFolders(string $inside): array
    {
        return DomainFileReader::domainFolders($inside);
    }

    /**
     * The code of the app and the domains with their tests, fixtures left out: what a rule names in paths() when the
     * calls in tests count too.
     *
     * @return list<string>
     */
    protected static function codeWithTests(): array
    {
        return [base_path('app'), ...self::domainCode(), ...self::testFolders()];
    }

    /**
     * The tests of the app and of every domain, fixtures left out: what a rule about tests names in paths().
     *
     * @return list<string>
     */
    protected static function testFolders(): array
    {
        $tests = array_filter(
            self::pathsMatching(base_path('tests/*')),
            static fn (string $path): bool => basename(rtrim($path, '/')) !== 'Fixtures',
        );

        return [...array_values($tests), ...self::domainFolders('tests')];
    }

    /**
     * The files and folders that match the pattern, as glob reads it: what a rule names in paths().
     *
     * @param  string  $pattern
     * @return list<string>
     */
    protected static function pathsMatching(string $pattern): array
    {
        return DomainFileReader::pathsMatching($pattern);
    }

    /**
     * Whether a rule that judges files apart reads a migration the list of shipped ones already names.
     */
    public function judgesShippedMigrations(): bool
    {
        return false;
    }

    /**
     * Judges the facts of every walked file together; a rule of one file alone reports its facts as they are.
     *
     * @param  array<string, list<TFact>>  $facts  by absolute file path
     * @return list<mixed> the findings, empty when the project keeps the rule
     */
    public function validate(array $facts): array
    {
        return array_merge([], ...array_values($facts));
    }

    /**
     * The rule's own tests, for what its fixtures cannot say, such as judging the project against more than its facts.
     * A rule whose tests hold a test is judged on the project by them, not by the plain project check.
     *
     * @return CodeValidatorTestCase<TFact>
     */
    abstract public function tests(): CodeValidatorTestCase;

    /**
     * The refactor tool that fixes what the rule finds, none when a user fixes it; ArchitectureTest runs it on each
     * fixture case that says what the rule still finds after it.
     */
    public function fixingTool(): RefactorTool|null
    {
        return null;
    }

    /**
     * What a failure asks the reader to do.
     */
    public function message(): string
    {
        return '';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return static::class;
    }

    /**
     * The files whose code this rule's facts rest on beside its own class; the walker folds them into its version.
     *
     * @return list<string>
     */
    #[Override]
    public function codeFiles(): array
    {
        return [];
    }

    /**
     * Matches the pattern against the text, as preg_match does: the one way a validator uses a regular expression, so
     * every pattern a rule applies goes through its base and reads only what the walker handed it.
     *
     * @param  string  $pattern
     * @param  string  $text
     * @param  array<array-key, mixed>  $matches
     * @param  0|256|512|768  $flags
     *
     * @param-out  array<array-key, mixed>  $matches
     *
     * @return int
     */
    protected static function regexMatch(
        string $pattern,
        string $text,
        array|null &$matches = null,
        int $flags = 0,
    ): int {
        return (int) preg_match($pattern, $text, $matches, $flags);
    }

    /**
     * Every match of the pattern in the text, as preg_match_all does.
     *
     * @param  string  $pattern
     * @param  string  $text
     * @param  array<array-key, mixed>  $matches
     * @param  int  $flags
     *
     * @param-out  array<array-key, mixed>  $matches
     *
     * @return int
     */
    protected static function regexMatchAll(
        string $pattern,
        string $text,
        array|null &$matches = null,
        int $flags = PREG_PATTERN_ORDER,
    ): int {
        return (int) preg_match_all($pattern, $text, $matches, $flags);
    }

    /**
     * The text with each match of the pattern replaced, as preg_replace does.
     *
     * @param  string|list<string>  $pattern
     * @param  string|list<string>  $replacement
     * @param  string  $text
     * @param  int  $limit
     * @return string
     */
    protected static function regexReplace(
        string|array $pattern,
        string|array $replacement,
        string $text,
        int $limit = -1,
    ): string {
        return (string) preg_replace($pattern, $replacement, $text, $limit);
    }

    /**
     * The text with each match of the pattern replaced by what the callback makes of it, as preg_replace_callback does.
     */
    protected static function regexReplaceCallback(
        string $pattern,
        callable $callback,
        string $text,
        int $limit = -1,
    ): string {
        return (string) preg_replace_callback($pattern, $callback, $text, $limit);
    }

    /**
     * The text split on the pattern, as preg_split does; with PREG_SPLIT_OFFSET_CAPTURE each piece comes with its
     * offset.
     *
     * @param  string  $pattern
     * @param  string  $text
     * @param  int  $limit
     * @param  int  $flags
     * @return ($flags is 4|5|6|7 ? list<array{string, int}> : list<string>)
     */
    protected static function regexSplit(string $pattern, string $text, int $limit = -1, int $flags = 0): array
    {
        return preg_split($pattern, $text, $limit, $flags) ?: [];
    }

    /**
     * The text with every character a pattern reads as syntax escaped, as preg_quote does.
     */
    protected static function regexQuote(string $text, string|null $delimiter = null): string
    {
        return preg_quote($text, $delimiter);
    }

    /**
     * The entries of the list that match the pattern, as preg_grep does.
     *
     * @param  string  $pattern
     * @param  array<array-key, string>  $list
     * @return array<array-key, string>
     */
    protected static function regexFilter(string $pattern, array $list): array
    {
        return preg_grep($pattern, $list) ?: [];
    }
}
