<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ScriptDiagnostic extends Data
{
    public function __construct(
        public readonly string $code,
        public readonly string $message,
        public readonly int $line,
        public readonly int $column,
        public readonly int $length,
        public readonly string $expectedForm,
    ) {}
}
