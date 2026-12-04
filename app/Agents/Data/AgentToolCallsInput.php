<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agent whose tool call log is read.
 */
#[TypeScript]
final class AgentToolCallsInput extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
    ) {}
}
