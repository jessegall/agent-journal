<?php

declare(strict_types=1);

namespace App\Support\Declarations\Exceptions;

use App\Http\Navigation\Exceptions\ClientDeclarationError;

/**
 * A menu item that the application refuses to start with.
 */
final class InvalidMenuDeclaration extends ClientDeclarationError
{
    public static function menuMissing(string $owner, string $item, string $menu): self
    {
        return new self("{$owner}'s menu item {$item} joins the menu {$menu}, which no installed domain declares.");
    }
}
