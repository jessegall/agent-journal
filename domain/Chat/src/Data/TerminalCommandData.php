<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Deprecated\Processes\Models\ProcessRun;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One command an agent ran, as its terminal lists it: the line, whether it still runs, and how it ended.
 *
 * @deprecated
 */
#[TypeScript]
final class TerminalCommandData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        public readonly string $line,
        public readonly bool $isRunning,
        public readonly int|null $exitCode = null,
        public readonly string|null $startedAt = null,
    ) {}

    public static function commandOf(ProcessRun $run): self
    {
        $pieces = $run->segments_in_order;
        $last = $pieces->last();
        $isEnded = $run->areLoadedSegmentsFinal();
        $exitCode = $isEnded ? $last?->end_code : null;
        $startedAt = $pieces->first()?->started_at?->toIso8601String();

        return new self($run->id, $run->command_line, ! $isEnded, $exitCode, $startedAt);
    }
}
