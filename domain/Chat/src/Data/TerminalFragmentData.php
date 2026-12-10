<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Deprecated\Processes\Enums\OutputStream;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class TerminalFragmentData extends Data
{
    public function __construct(
        public readonly string $fragmentKey,
        public readonly OutputStream $stream,
        public readonly int $startByte,
        public readonly int $endByte,
        public readonly string $bytesBase64,
    ) {}
}
