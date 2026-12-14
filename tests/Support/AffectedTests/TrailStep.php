<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * How the walk reached one file: its ring, the names that led to it and the files those names came from.
 */
final readonly class TrailStep
{
    /**
     * @param  string  $file  the reached file, relative to the project root
     * @param  int  $step  the ring it was reached in, 0 for a changed file
     * @param  list<string>  $via  the classes, routes or tables of the ring before that it names
     * @param  list<string>  $from  the files of the ring before that declare those names
     */
    public function __construct(
        public string $file,
        public int $step,
        public array $via = [],
        public array $from = [],
    ) {}
}
