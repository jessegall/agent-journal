<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

use Override;

/**
 * The left arrow.
 */
final readonly class LeftKey extends MenuKey
{
    #[Override]
    public function input(): array
    {
        return [
            'left',
        ];
    }

    #[Override]
    public function name(): string
    {
        return '←';
    }
}
