<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a submitted start stands: pending, accepted with its session and process generation, or refused with its
 * reason code, explanation and one next step.
 *
 * @deprecated
 */
#[TypeScript]
final class StartReceiptData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $requestId,
        public readonly string $state,
        #[Ulid]
        public readonly string|Optional|null $sessionId,
        public readonly int|Optional|null $generation,
        public readonly string|Optional $reasonCode,
        public readonly string|Optional $explanation,
        public readonly string|Optional $remedy,
    ) {}
}
