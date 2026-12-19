<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Contracts;

use App\Http\TerminalMenus\TerminalMenu;

/**
 * A domain that has screens a terminal shows without a journal, written to files ahead of time.
 */
interface PregeneratedMenuProvider
{
    /**
     * The screens of the domain written ahead of time.
     *
     * @return list<class-string<TerminalMenu>>
     */
    public function pregeneratedMenus(): array;
}
