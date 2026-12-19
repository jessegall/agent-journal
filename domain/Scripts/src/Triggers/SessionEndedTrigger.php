<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Dto\SessionPayload;
use Override;

/**
 * The hook SessionEnded.
 */
final readonly class SessionEndedTrigger extends HookTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return HookType::SessionEnded->name;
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
        return HookType::SessionEnded;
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
