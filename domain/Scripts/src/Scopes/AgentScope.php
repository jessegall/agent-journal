<?php

declare(strict_types=1);

namespace Domain\Scripts\Scopes;

use Domain\Scripts\Attributes\ScopeName;
use Override;

/**
 * Every agent: the actors the type of actor Agent holds, whichever domain adds it.
 */
#[ScopeName('Agent')]
final readonly class AgentScope extends RecipientScope
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        return ['Agent'];
    }
}
