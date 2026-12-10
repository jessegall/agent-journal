<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agent whose chat with the viewer starts.
 *
 * @deprecated
 */
#[TypeScript]
final class StartPairInput extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
    ) {}
}
