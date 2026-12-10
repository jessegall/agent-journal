<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Declarations\Exceptions;

use App\Deprecated\Http\Navigation\Exceptions\ClientDeclarationError;

/**
 * A menu item that the application refuses to start with.
 *
 * @deprecated
 */
final class InvalidMenuDeclaration extends ClientDeclarationError
{
    public static function menuMissing(string $owner, string $item, string $menu): self
    {
        return new self("{$owner}'s menu item {$item} joins the menu {$menu}, which no installed domain declares.");
    }

    public static function routeMissing(string $route): self
    {
        return new self("A menu item names the route {$route}, which is not registered.");
    }

    public static function subjectMissing(string $owner, string $item, string $menu): self
    {
        return new self("{$owner}'s menu item {$item} builds on the subject of {$menu}, which opens on no subject.");
    }
}
