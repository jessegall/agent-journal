<?php

declare(strict_types=1);

namespace Domain\Scripts\Scopes;

use Domain\Core\Actors\ActorsDomain;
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
    public static function domain(): string
    {
        return ActorsDomain::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        return ['User'];
    }
}
