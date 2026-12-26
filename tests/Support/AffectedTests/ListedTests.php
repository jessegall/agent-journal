<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * The tests an affected run takes of those PHPUnit lists, up to a limit. A method that runs with several sets of data
 * counts as often as it runs.
 */
final readonly class ListedTests
{
    /**
     * A line of the list: the class, the method and what follows it for a set of data, such as #0 or "a name".
     */
    private const string LINE = '/^ - (?<class>[\w\\\\]+)::(?<method>\w+)(?<data>#\d+|".*")?$/m';

    /**
     * @param  list<string>  $patterns  a pattern for each test, nearest first
     * @param  int  $leftOut  the listed tests past the limit
     */
    private function __construct(public array $patterns, public int $leftOut) {}

    /**
     * The nearest tests of the selection up to the limit, from what `phpunit --list-tests` printed for it.
     *
     * @param  AffectedTestSelection  $selection
     * @param  string  $listing
     * @param  int  $mostTests
     * @return self
     */
    public static function nearestOf(AffectedTestSelection $selection, string $listing, int $mostTests): self
    {
        $listed = self::patternsByMethod($listing);
        $nearest = [];

        foreach ($selection->tests as $test) {
            foreach ($test->methods as $method) {
                $nearest = [...$nearest, ...$listed["{$test->class}::{$method}"] ?? []];
            }
        }

        return new self(array_slice($nearest, 0, $mostTests), max(0, count($nearest) - $mostTests));
    }

    /**
     * How many tests the run takes.
     */
    public function count(): int
    {
        return count($this->patterns);
    }

    /**
     * The PHPUnit name filters that select exactly these tests.
     *
     * @return list<string>
     */
    public function filters(): array
    {
        return NameFilters::of($this->patterns);
    }

    /**
     * The pattern of each listed test, by its class and method.
     *
     * @param  string  $listing
     * @return array<string, list<string>>
     */
    private static function patternsByMethod(string $listing): array
    {
        preg_match_all(self::LINE, $listing, $lines, PREG_SET_ORDER);

        $patterns = [];

        foreach ($lines as $line) {
            $name = "{$line['class']}::{$line['method']}";
            $data = $line['data'] ?? '';
            $suffix = $data === '' ? '' : " with data set {$data}";

            $patterns[$name][] = preg_quote($name.$suffix, '~').'$';
        }

        return $patterns;
    }
}
