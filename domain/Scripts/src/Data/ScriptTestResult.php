<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ScriptTestResult extends Data
{
    /**
     * @param  list<string>  $commands
     * @param  list<string>  $refusedCommands
     * @param  list<ScriptTestReceipt>  $receipts
     * @param  list<ScriptTraceStep>  $trace
     */
    public function __construct(
        public readonly int $ordinal,
        public readonly string $trigger,
        public readonly array $commands,
        public readonly array $refusedCommands,
        public readonly string $stdout,
        public readonly string $stderr,
        public readonly int $exitCode,
        public readonly bool $matches,
        public readonly int|null $line,
        #[DataCollectionOf(ScriptTestReceipt::class)]
        public readonly array $receipts = [],
        #[DataCollectionOf(ScriptTraceStep::class)]
        public readonly array $trace = [],
    ) {}
}
