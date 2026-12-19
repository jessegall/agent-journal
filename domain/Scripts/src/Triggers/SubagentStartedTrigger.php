<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Dto\SessionPayload;
use Override;

/**
 * The hook SubagentStarted: a native subagent of the agent's program started.
 */
final readonly class SubagentStartedTrigger extends HookTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return HookType::SubagentStarted->name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function domain(): string
    {
        return AgentsDomain::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): HookType
    {
        return HookType::SubagentStarted;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): string
    {
        return SessionPayload::class;
    }
}
