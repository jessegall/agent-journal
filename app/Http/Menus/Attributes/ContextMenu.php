<?php

declare(strict_types=1);

namespace App\Http\Menus\Attributes;

use Attribute;

/**
 * Makes the class a menu the page opens on a mark; its key is the first part of that mark, such as record.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ContextMenu
{
    public function __construct(public string $key) {}
}
