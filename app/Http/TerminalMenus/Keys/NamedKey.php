<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

use Override;

/**
 * A key a person chose, shown by the name it was given, such as F12, which the menu library reads as f12.
 */
final readonly class NamedKey extends MenuKey
{
    public function __construct(private string $keyName) {}

    #[Override]
    public function input(): array
    {
        return [
            strtolower($this->keyName),
        ];
    }

    #[Override]
    public function name(): string
    {
        return $this->keyName;
    }
}
