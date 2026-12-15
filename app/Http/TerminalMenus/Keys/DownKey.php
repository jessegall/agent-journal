<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

use Override;

/**
 * The down arrow.
 */
final readonly class DownKey extends MenuKey
{
    #[Override]
    public function input(): array
    {
        return [
            'down',
        ];
    }

    #[Override]
    public function name(): string
    {
        return '↓';
    }
}
