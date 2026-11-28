<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agent whose chat with the viewer starts.
 */
#[TypeScript]
final class StartPairInput extends Data
{
    public function __construct(
        public readonly string $agentId,
    ) {}
}
