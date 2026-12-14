<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Scripting;

use Override;

/**
 * Every agent: the actors the type of actor Agent holds, whichever domain adds it.
 */
final readonly class AgentScope extends RecipientScope
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'Agent';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        return [
            'Agent',
        ];
    }
}
