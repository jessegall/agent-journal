<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ScriptTestAnswer extends Data
{
    /**
     * @param list<string> $commands
     * @param list<string> $refusedCommands
     * @param list<ScriptTestReceipt> $receipts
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
    ) {}
}
