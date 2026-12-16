<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Scripting;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Dto\SessionPayload;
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
