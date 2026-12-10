<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\ScrollReadStatus;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ScrollReadFailureData extends Data
{
    public function __construct(
        public readonly ScrollReadStatus $status,
        public readonly int $requestId,
    ) {}
}
