<?php

declare(strict_types=1);

namespace App\Engine\Shell\Scripts\Dto;

/**
 * What a shell line does with scripts: those it runs, and the files it writes text into.
 */
final readonly class ScriptReading
{
    /**
     * @param  list<ScriptRun>  $runs
     * @param  list<string>  $writtenPaths
     */
    public function __construct(public array $runs = [], public array $writtenPaths = []) {}

    /**
     * This reading with what the other one found after it.
     */
    public function with(self $other): self
    {
        return new self([...$this->runs, ...$other->runs], [...$this->writtenPaths, ...$other->writtenPaths]);
    }
}
