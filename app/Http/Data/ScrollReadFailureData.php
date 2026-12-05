<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Http\Enums\ScrollReadStatus;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ScrollReadFailureData extends Data
{
    public function __construct(
        public readonly ScrollReadStatus $status,
        public readonly int $requestId,
    ) {}
}
