<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Dto\PromptPayload;
use Override;

/**
 * The hook PromptSubmitted.
 */
final readonly class PromptSubmittedTrigger extends HookTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return HookType::PromptSubmitted->name;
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
        return HookType::PromptSubmitted;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): string
    {
        return PromptPayload::class;
    }
}
