<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Deprecated\Processes\Enums\OutputStream;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class TerminalSelectorData extends Data
{
    public const string WIRE_TYPE = "{runId: string; piece: number | null; segmentId: string | null; stream: 'stdout' | 'stderr' | 'merged' | null}";

    public function __construct(
        #[Ulid]
        public readonly string $runId,
        public readonly int|null $piece = null,
        public readonly OutputStream|null $stream = null,
        #[Ulid]
        public readonly string|null $segmentId = null,
    ) {}
}
