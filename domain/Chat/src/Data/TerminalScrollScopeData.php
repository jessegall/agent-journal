<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class TerminalScrollScopeData extends Data
{
    public function __construct(
        public readonly string $slot,
        public readonly string $runId,
        public readonly string $token,
        public readonly string $output,
        public readonly string $position,
        public readonly string $status,
    ) {}
}
