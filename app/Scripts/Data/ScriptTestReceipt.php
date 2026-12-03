<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One command reached by a rehearsal, with its run-local response. */
#[TypeScript]
final class ScriptTestReceipt extends Data
{
    /** @param array<string, mixed> $arguments */
    public function __construct(
        public readonly string $command,
        public readonly array $arguments,
        public readonly bool $admitted,
        public readonly bool|null $response,
    ) {}
}
