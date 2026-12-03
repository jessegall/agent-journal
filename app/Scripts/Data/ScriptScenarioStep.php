<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ScriptScenarioStep extends Data
{
    /**
     * @param array<string, mixed> $payload
     * @param list<string> $expectedCommands
     * @param array<string, bool> $reads
     * @param array<string, bool> $commandResults
     */
    public function __construct(
        public readonly string $trigger,
        public readonly array $payload,
        public readonly array $expectedCommands = [],
        public readonly int $expectedExit = 0,
        public readonly array $reads = [],
        public readonly array $commandResults = [],
        public readonly bool $expectedRefusal = false,
    ) {}
}
