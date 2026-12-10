<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The request id the browser kept for a start whose reply was lost.
 *
 * @deprecated
 */
#[TypeScript]
final class StartReceiptInput extends Data
{
    public function __construct(#[Max(64)]
        public readonly string $request) {}
}
