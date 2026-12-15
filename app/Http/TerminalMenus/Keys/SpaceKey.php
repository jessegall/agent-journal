<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

use Override;

/**
 * The space bar, which the menu library reads as a typed space.
 */
final readonly class SpaceKey extends MenuKey
{
    #[Override]
    public function input(): array
    {
        return [
            'text: ',
        ];
    }

    #[Override]
    public function name(): string
    {
        return 'Space';
    }
}
