<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

use Override;

/**
 * The right arrow.
 */
final readonly class RightKey extends MenuKey
{
    #[Override]
    public function input(): array
    {
        return [
            'right',
        ];
    }

    #[Override]
    public function name(): string
    {
        return '→';
    }
}
