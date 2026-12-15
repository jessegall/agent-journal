<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

use Override;

/**
 * A letter pressed with Control, such as Ctrl+U.
 */
final readonly class ControlKey extends MenuKey
{
    public function __construct(private string $letter) {}

    #[Override]
    public function input(): array
    {
        return [
            'ctrl+'.strtolower($this->letter),
        ];
    }

    #[Override]
    public function name(): string
    {
        return 'Ctrl+'.strtoupper($this->letter);
    }
}
