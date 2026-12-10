<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One command reached by a rehearsal, with its run-local response.
 *
 * @deprecated
 */
#[TypeScript]
final class ScriptTestReceipt extends Data
{
    public function __construct(
        public readonly string $command,
        public readonly string $arguments,
        public readonly bool $isAdmitted,
        public readonly bool|null $response = null,
    ) {}
}
