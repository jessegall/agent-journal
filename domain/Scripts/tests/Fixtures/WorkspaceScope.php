<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use Domain\Scripts\Attributes\ScopeName;
use Domain\Scripts\Scopes\RecipientScope;
use Override;

/**
 * Every connected workspace.
 */
#[ScopeName('Workspace')]
final readonly class WorkspaceScope extends RecipientScope
{
    #[Override]
    public function recipients(): array
    {
        return ['Workspace'];
    }
}
