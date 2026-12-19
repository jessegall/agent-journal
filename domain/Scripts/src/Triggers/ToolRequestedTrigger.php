<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Dto\ToolPayload;
use Override;

/**
 * The hook ToolRequested.
 */
final readonly class ToolRequestedTrigger extends HookTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return HookType::ToolRequested->name;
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
        return HookType::ToolRequested;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): string
    {
        return ToolPayload::class;
    }
}
