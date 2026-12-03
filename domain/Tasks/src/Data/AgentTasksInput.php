<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agent whose tasks a read lists.
 */
#[TypeScript]
final class AgentTasksInput extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
    ) {}
}
