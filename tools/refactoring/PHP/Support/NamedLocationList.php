<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\Option;

/**
 * The places a tool is given as lines `<file>:<line> <name>`, each with the name chosen for it when the line has one.
 */
final readonly class NamedLocationList
{
    /**
     * A line: its place, then the name chosen for it after white space, when it has one.
     */
    private const string LINE = '/^(\S*)(?:\s+(.*))?$/s';

    /**
     * @param  array<string, list<int>>  $locations  the flagged lines, by file path from the project
     * @param  array<string, string>  $names  the name chosen for each, by "file:line"
     */
    private function __construct(
        public array $locations,
        public array $names,
    ) {}

    /**
     * The places the lines name, and the names they give.
     *
     * @param  list<string>  $lines
     * @return self
     */
    public static function fromLines(array $lines): self
    {
        $locations = [];
        $names = [];

        foreach ($lines as $line) {
            if (preg_match(self::LINE, trim($line), $words) !== 1) {
                continue;
            }

            $location = $words[1];
            [$file, $number] = explode(':', $location) + [1 => '0'];

            $locations[$file][] = (int) $number;

            foreach (Option::fromArraysValue($words, 2) as $name) {
                $names[$location] = $name;
            }
        }

        return new self($locations, $names);
    }
}
