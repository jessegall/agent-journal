<?php

declare(strict_types=1);

namespace App\Agents\Values;

use App\CommandRules\Enums\CommandEffect;
use App\CommandRules\Enums\CommandType;
use App\Processes\Enums\PartJoin;

/**
 * One simple command of a shell line: the program, its arguments, its effect on files, what type of command it is and
 * how it joins the next part.
 */
final readonly class CommandPart
{
    /**
     * @param  list<string>  $arguments
     * @param  bool  $isTestOrBuild  whether the part runs a build or a test, which only start_process runs
     */
    public function __construct(
        public string $program,
        public array $arguments,
        public CommandEffect $effect,
        public CommandType $type,
        public bool $isTestOrBuild,
        public PartJoin $join = PartJoin::End,
    ) {}

    /**
     * @param  list<string>  $executables
     */
    public function hasExecutableIn(array $executables): bool
    {
        return in_array(basename($this->program), $executables, true);
    }
}
