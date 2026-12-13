<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Scripting;

use App\Engine\States\Enums\HookType;
use Override;

/**
 * The hook StopRequested.
 */
final readonly class StopRequestedTrigger extends HookTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return HookType::StopRequested->name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): HookType
    {
        return HookType::StopRequested;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): string
    {
        return StopPayload::class;
    }
}
