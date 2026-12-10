<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class CloneProgressData extends Data
{
    public function __construct(
        public readonly int $percent,
        public readonly string $received,
    ) {}
}
