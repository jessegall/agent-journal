<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

use Override;

/**
 * The Escape key.
 */
final readonly class EscapeKey extends MenuKey
{
    #[Override]
    public function input(): array
    {
        return [
            'escape',
        ];
    }

    #[Override]
    public function name(): string
    {
        return 'Esc';
    }
}
