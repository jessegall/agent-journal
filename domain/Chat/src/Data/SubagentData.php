<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Deprecated\Drivers\DriverKey;
use Domain\Chat\Dtos\Support\ChatAgent;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One agent another agent dispatched, as the subagent view lists it: its name, its status as every screen shows it,
 * the driver of its session and how many children it dispatched in turn.
 *
 * @deprecated
 */
#[TypeScript]
final class SubagentData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly AgentStatusData $status,
        public readonly DriverKey|null $sessionDriver,
        public readonly int $childCount,
    ) {}

    public static function fromChatAgent(ChatAgent $agent, int $childCount): self
    {
        $status = AgentStatusData::fromAgentStatus($agent->status);

        return new self($agent->agentId, $agent->name, $status, $agent->sessionDriver, $childCount);
    }
}
