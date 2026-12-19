<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Dto\SessionPayload;
use Override;

/**
 * The hook SessionResumed.
 */
final readonly class SessionResumedTrigger extends HookTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return HookType::SessionResumed->name;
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
        return HookType::SessionResumed;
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
