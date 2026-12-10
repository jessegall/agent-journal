<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Services\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How many services one group holds, and whether the group could be read at all.
 *
 * @deprecated
 */
#[TypeScript]
final class ServiceCountData extends Data
{
    public function __construct(
        public readonly bool $isAvailable,
        public readonly int $count,
    ) {}
}
