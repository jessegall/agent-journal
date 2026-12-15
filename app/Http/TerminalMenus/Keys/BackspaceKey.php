<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

use Override;

/**
 * The Backspace key.
 */
final readonly class BackspaceKey extends MenuKey
{
    #[Override]
    public function input(): array
    {
        return [
            'backspace',
        ];
    }

    #[Override]
    public function name(): string
    {
        return 'Backspace';
    }
}
