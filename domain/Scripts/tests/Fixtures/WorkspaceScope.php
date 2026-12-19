<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use Domain\Scripts\Scopes\RecipientScope;
use Override;

/**
 * Every connected workspace.
 */
final readonly class WorkspaceScope extends RecipientScope
{
    #[Override]
    public static function key(): string
    {
        return 'Workspace';
    }

    #[Override]
    public static function domain(): string
    {
        return WorkspaceWordsDomain::class;
    }

    #[Override]
    public function recipients(): array
    {
        return ['Workspace'];
    }
}
