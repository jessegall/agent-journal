<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Exceptions;

use LogicException;

/**
 * A screen listed for writing ahead of time names no file to be written to.
 */
final class MenuNotPregenerated extends LogicException
{
    /**
     * The screen has no Pregenerated attribute.
     */
    public static function withoutPath(string $menu): self
    {
        return new self("{$menu} has no Pregenerated attribute that names its file.");
    }
}
