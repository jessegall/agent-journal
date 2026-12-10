<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class TerminalScrollScopeData extends Data
{
    public function __construct(
        public readonly string $slot,
        #[Ulid]
        public readonly string $runId,
        public readonly string $token,
        public readonly string $output,
        public readonly string $position,
        public readonly string $status,
    ) {}
}
