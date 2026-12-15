<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

use Override;

/**
 * The up arrow.
 */
final readonly class UpKey extends MenuKey
{
    #[Override]
    public function input(): array
    {
        return [
            'up',
        ];
    }

    #[Override]
    public function name(): string
    {
        return '↑';
    }
}
