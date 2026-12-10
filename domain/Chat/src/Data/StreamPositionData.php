<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Deprecated\Processes\Enums\OutputStream;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A byte of one stream of a part's output.
 *
 * @deprecated
 */
#[TypeScript]
final class StreamPositionData extends Data
{
    public function __construct(
        public readonly OutputStream $stream,
        #[Min(0)]
        public readonly int $byte,
    ) {}
}
