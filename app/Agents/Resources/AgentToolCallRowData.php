<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Agents\Models\AgentToolCall;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of an agent's tool call log: the tool, its outcome (ok or the refusal's code), how long it took and when.
 */
#[TypeScript]
final class AgentToolCallRowData extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $tool,
        public readonly string $outcome,
        public readonly bool $isRefused,
        public readonly int $milliseconds,
        public readonly CarbonImmutable $calledAt,
    ) {}

    public static function fromAgentToolCall(AgentToolCall $call): self
    {
        return new self(
            $call->id,
            $call->tool,
            $call->outcome,
            $call->isRefused(),
            $call->milliseconds,
            $call->created_at,
        );
    }
}
