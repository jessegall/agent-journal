<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use Domain\Core\Actors\Scripting\RecipientScope;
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
    public function recipients(): array
    {
        return [
            'Workspace',
        ];
    }
}
