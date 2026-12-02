<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\Agents\Data\CommandPart;
use App\CommandRules\Enums\CommandType;
use App\CommandRules\Enums\ParseOutcome;
use App\Processes\Enums\ShellDialect;
use Spatie\LaravelData\Dto;

/**
 * A shell line as the Processes parser read it: the source, its dialect, how far the parse got, and its parts.
 */
final class ShellCommand extends Dto
{
    /**
     * @param  list<CommandPart>  $parts  each simple command of the line, in order
     */
    public function __construct(
        public readonly string $source,
        public readonly ShellDialect $dialect,
        public readonly ParseOutcome $outcome,
        public readonly array $parts,
        // Whether the line sends a command to the background with &.
        public readonly bool $hasBackgroundJob = false,
    ) {}

    /**
     * Whether running the line changes files, or could: a line the parser could not read fully counts as one that
     * does. It says what the line does, not what anyone is allowed to do.
     */
    public function changesFiles(): bool
    {
        if (! $this->outcome->isComplete()) {
            return true;
        }

        foreach ($this->parts as $part) {
            if ($part->effect->changesFiles()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the line belongs in start_process: a part runs a test or a build and every part is known, so a line
     * with an unknown part keeps the remedy of its unknown command first.
     */
    public function needsStartProcess(): bool
    {
        return array_any($this->parts, fn (CommandPart $part) => $part->isTestOrBuild)
            && ! array_any($this->parts, fn (CommandPart $part) => $part->type === CommandType::Unknown);
    }

    /**
     * Whether running the line only reads: the parser read it whole and no part of it changes files or could.
     */
    public function readsOnly(): bool
    {
        return ! $this->changesFiles();
    }
}
