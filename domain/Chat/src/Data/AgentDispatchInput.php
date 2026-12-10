<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Agents\Enums\DispatchSetting;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner switches one of an agent's dispatch rights from its menu: journal subagents or its driver's own.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentDispatchInput extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        public readonly DispatchSetting $setting,
        public readonly bool $isEnabled,
    ) {}
}
