<?php

declare(strict_types=1);

namespace Domain\Scripts\Scopes;

use Domain\Scripts\Attributes\ScopeName;
use Override;

/**
 * Every user: the actors the type of actor User holds, whichever domain adds it.
 */
#[ScopeName('User')]
final readonly class UserScope extends RecipientScope
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        return ['User'];
    }
}
