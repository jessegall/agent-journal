<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Shell\Classifying\Dto\LineClassification;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Parsing\Dto\Argument;
use App\Engine\Shell\Parsing\Enums\ShellDialect;

/**
 * One program run with its arguments, the object the call classifiers talk to: it reads its arguments and has the
 * commands and lines it runs classified one level deeper.
 */
final readonly class ProgramCall
{
    /**
     * @param  string  $program
     * @param  list<Argument>  $arguments  the arguments after the program
     * @param  bool  $isNamedByPath  whether the program was named by a path, such as ./build, not found on the PATH
     * @param  int  $depth
     * @param  RuleBasedClassifier  $classifier
     */
    public function __construct(
        public string $program,
        public array $arguments,
        public bool $isNamedByPath,
        private int $depth,
        private RuleBasedClassifier $classifier,
    ) {}

    /**
     * This call with other arguments, such as git's after its global options.
     *
     * @param  list<Argument>  $arguments
     * @return self
     */
    public function withArguments(array $arguments): self
    {
        return clone ($this, ['arguments' => $arguments]);
    }

    /**
     * A cursor over the call's arguments.
     */
    public function cursor(): ArgumentCursor
    {
        return new ArgumentCursor($this->arguments);
    }

    /**
     * What a command this call runs does, its program first.
     *
     * @param  list<Argument>  $command
     * @return SegmentClassification
     */
    public function classifyCommand(array $command): SegmentClassification
    {
        return $this->classifier->classifyCommand($command, $this->depth + 1);
    }

    /**
     * What a line this call runs as shell source does.
     */
    public function classifyLine(string $source, ShellDialect $dialect): LineClassification
    {
        return $this->classifier->classifySource($source, $dialect, $this->depth + 1);
    }

    /**
     * A segment of this program that is not known for this reason.
     */
    public function unknown(UnresolvedReason $reason): SegmentClassification
    {
        return SegmentClassification::unknown($this->program, $reason);
    }
}
