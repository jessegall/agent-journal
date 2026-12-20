<?php

declare(strict_types=1);

namespace App\Http\Menus\Attributes;

use Attribute;

/**
 * Names the menu of another owner a class adds to, by its key, such as record.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ExtendsMenu
{
    public function __construct(public string $menuKey) {}
}
