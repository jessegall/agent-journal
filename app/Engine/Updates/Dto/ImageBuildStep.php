<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;

/**
 * A step of an image build that runs: its stage, its number of the steps of that stage, the command, the packages the
 * command has cargo compile and those cargo began with.
 */
final class ImageBuildStep extends JournalDto
{
    /**
     * @param  string  $stage
     * @param  int  $number
     * @param  int  $count
     * @param  string  $command
     * @param  list<string>  $packages
     * @param  list<string>  $compiled
     */
    public function __construct(
        public readonly string $stage,
        public readonly int $number,
        public readonly int $count,
        public readonly string $command,
        public readonly array $packages,
        public readonly array $compiled = [],
    ) {}

    /**
     * The step once cargo began with the package; unchanged for a package its command does not name.
     */
    public function compiling(string $package): self
    {
        if (! in_array($package, $this->packages, true) || in_array($package, $this->compiled, true)) {
            return $this;
        }

        return new self(
            $this->stage,
            $this->number,
            $this->count,
            $this->command,
            $this->packages,
            [...$this->compiled, $package],
        );
    }

    /**
     * Whether cargo began with a package of the step.
     */
    public function isCompiling(): bool
    {
        return $this->compiled !== [];
    }

    /**
     * What the step works on: the programs it compiles, else its number among the steps of its stage.
     */
    public function part(): BuildPart
    {
        if ($this->isCompiling()) {
            return new BuildPart($this->stage, count($this->compiled), count($this->packages), true);
        }

        return new BuildPart($this->stage, $this->number, $this->count, false);
    }
}
