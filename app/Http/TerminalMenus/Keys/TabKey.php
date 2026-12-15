<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

use Override;

/**
 * The Tab key.
 */
final readonly class TabKey extends MenuKey
{
    #[Override]
    public function input(): array
    {
        return [
            'tab',
        ];
    }

    #[Override]
    public function name(): string
    {
        return 'Tab';
    }
}
