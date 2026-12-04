<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One command an agent ran, as its terminal lists it: the line, whether it still runs, and how it ended.
 */
#[TypeScript]
final class TerminalCommandData extends Data
{
    public function __construct(
        public readonly string $runId,
        public readonly string $line,
        public readonly bool $isRunning,
        public readonly int|null $exitCode,
        public readonly string|null $startedAt,
    ) {}
}
