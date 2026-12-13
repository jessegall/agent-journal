<?php

declare(strict_types=1);

namespace App\Http\Menus\Exceptions;

use LogicException;

/**
 * A menu built against its rules, such as two forms of one dialog name.
 */
final class MenuRefused extends LogicException
{
    /**
     * Two different forms under one dialog name.
     */
    public static function twoForms(string $dialog): self
    {
        return new self("The menu holds two different forms named {$dialog}.");
    }

    /**
     * A form added to the menu of a reader that has none.
     */
    public static function readerWithoutMenu(string $title): self
    {
        return new self("The reader {$title} has no menu to add a form to.");
    }
}
