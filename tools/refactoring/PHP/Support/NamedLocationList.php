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
            [$location, $name] = preg_split('/\s+/', trim($line), 2) + [1 => ''];
            [$file, $number] = explode(':', $location) + [1 => '0'];

            $locations[$file][] = (int) $number;

            if (Option::fromText($name)->isDefined()) {
                $names[$location] = $name;
            }
        }

        return new self($locations, $names);
    }
}
