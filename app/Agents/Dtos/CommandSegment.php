<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Processes\Enums\SegmentJoin;
use App\Shell\Enums\ShellEffect;
use App\Shell\Enums\ShellType;
use Spatie\LaravelData\Dto;

/**
 * One simple command of a shell line: the program, its arguments, its effect on files, what type of command it is and
 * how it joins the next segment.
 *
 * @deprecated
 */
final class CommandSegment extends Dto
{
    /**
     * @param  list<string>  $arguments
     * @param  bool  $isTestOrBuild  whether the segment runs a build or a test, which only start_process runs
     */
    public function __construct(
        public readonly string $program,
        public readonly array $arguments,
        public readonly ShellEffect $effect,
        public readonly ShellType $type,
        public readonly bool $isTestOrBuild,
        public readonly SegmentJoin $join = SegmentJoin::End,
    ) {}

    /**
     * @param  list<string>  $executables
     */
    public function hasExecutableIn(array $executables): bool
    {
        return in_array(basename($this->program), $executables, true);
    }
}
