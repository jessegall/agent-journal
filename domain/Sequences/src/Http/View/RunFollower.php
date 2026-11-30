<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\View;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An actor that follows sequence runs, by the text its runs are filtered with and the name it is shown by.
 */
#[TypeScript]
final class RunFollower extends Data
{
    public function __construct(
        public readonly string $actor,
        public readonly string $name,
    ) {}
}
