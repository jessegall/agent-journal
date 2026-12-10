<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Agents\Dtos\CommandSegment;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Shell\Enums\ParseOutcome;
use App\Deprecated\Shell\Enums\ShellType;
use Spatie\LaravelData\Dto;

/**
 * A shell line as the Processes parser read it: the source, its dialect, how far the parse got, and its segments.
 *
 * @deprecated
 */
final class ShellCommand extends Dto
{
    /**
     * @param  list<CommandSegment>  $segments  each simple command of the line, in order
     * @param  bool  $hasBackgroundJob  Whether the line sends a command to the background with &.
     */
    public function __construct(
        public readonly string $source,
        public readonly ShellDialect $dialect,
        public readonly ParseOutcome $outcome,
        public readonly array $segments,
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

        foreach ($this->segments as $segment) {
            if ($segment->effect->changesFiles()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the line belongs in start_process: a segment runs a test or a build and every segment is known, so a line
     * with an unknown segment keeps the remedy of its unknown command first.
     */
    public function needsStartProcess(): bool
    {
        return $this->hasTestOrBuild()
            && ! $this->hasUnknownSegment();
    }

    /**
     * Whether running the line only reads: the parser read it whole and no segment of it changes files or could.
     */
    public function readsOnly(): bool
    {
        return ! $this->changesFiles();
    }

    /**
     * The programs of the segments no rule knows, each once, in order.
     *
     * @return list<string>
     */
    public function unknownPrograms(): array
    {
        $unknown = array_filter($this->segments, fn (CommandSegment $segment) => $segment->type === ShellType::Unknown);

        $programs = array_map(fn (CommandSegment $segment) => $segment->program, $unknown);
        $unique = array_unique($programs);

        return array_values($unique);
    }

    private function hasTestOrBuild(): bool
    {
        return array_any($this->segments, fn (CommandSegment $segment) => $segment->isTestOrBuild);
    }

    private function hasUnknownSegment(): bool
    {
        return array_any($this->segments, fn (CommandSegment $segment) => $segment->type === ShellType::Unknown);
    }
}
