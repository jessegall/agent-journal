<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Scripting;

use Override;

/**
 * Every user: the actors the type of actor User holds, whichever domain adds it.
 */
final readonly class UserScope extends RecipientScope
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'User';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        return [
            'User',
        ];
    }
}
