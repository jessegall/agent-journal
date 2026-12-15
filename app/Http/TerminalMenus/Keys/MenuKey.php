<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Keys;

/**
 * A key a person presses on a terminal screen, shown in the key line by its name.
 */
abstract readonly class MenuKey
{
    /**
     * The key's name in the key line, such as Esc; a name, never a text of the language file.
     */
    abstract public function name(): string;
}
