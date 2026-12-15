<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

use Override;

/**
 * A letter key, such as D for the details, shown as its capital and pressed with or without Shift.
 */
final readonly class LetterKey extends MenuKey
{
    public function __construct(private string $letter) {}

    #[Override]
    public function input(): array
    {
        return [
            'text:'.strtolower($this->letter),
            'text:'.strtoupper($this->letter),
        ];
    }

    #[Override]
    public function name(): string
    {
        return strtoupper($this->letter);
    }
}
