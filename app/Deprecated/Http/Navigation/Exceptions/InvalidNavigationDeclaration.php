<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Exceptions;

use App\Deprecated\Http\Navigation\Exceptions\ClientDeclarationError;
/**
 * A navigation item that the application refuses to start with.
 *
 * @deprecated
 */
final class InvalidNavigationDeclaration extends ClientDeclarationError
{
    public static function nothingToOpen(string $label): self
    {
        return new self("Navigation item {$label} needs a page, child items or a children resolver.");
    }

    public static function valuesNotStrings(string $label, string $parameterType): self
    {
        return new self(
            "Navigation item {$label} must give its {$parameterType} values as a map of strings to strings.",
        );
    }

    public static function groupMissing(string $label, string $group): self
    {
        return new self(
            "Navigation item {$label} joins the sidebar group {$group}, which no installed domain declares.",
        );
    }

    public static function rootOnlyOnChild(string $label, string $child): self
    {
        return new self(
            "Navigation item {$label} has the child {$child} with a group or at the foot;"
            .' only a root item has either.',
        );
    }
}
