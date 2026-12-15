<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

use Override;

/**
 * The up and down arrows, shown as one key.
 */
final readonly class UpDownKey extends MenuKey
{
    #[Override]
    public function input(): array
    {
        return [
            'up',
            'down',
        ];
    }

    #[Override]
    public function name(): string
    {
        return '↑ ↓';
    }
}
