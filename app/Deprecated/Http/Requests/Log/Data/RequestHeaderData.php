<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Log\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One header a request came with, its values joined, or only that it was masked when its name says it holds a
 * secret.
 *
 * @deprecated
 */
#[TypeScript]
final class RequestHeaderData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string|null $value,
        public readonly bool $isMasked,
    ) {}
}
