<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Scripting;

use App\Engine\States\Enums\HookType;
use Override;
use Domain\Core\Agents\Dto\ToolPayload;

/**
 * The hook ToolFinished.
 */
final readonly class ToolFinishedTrigger extends HookTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return HookType::ToolFinished->name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): HookType
    {
        return HookType::ToolFinished;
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
