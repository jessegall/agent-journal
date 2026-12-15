<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

use Override;

/**
 * The Enter key.
 */
final readonly class EnterKey extends MenuKey
{
    #[Override]
    public function input(): array
    {
        return [
            'enter',
        ];
    }

    #[Override]
    public function name(): string
    {
        return 'Enter';
    }
}
