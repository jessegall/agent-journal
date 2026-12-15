<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use Attribute;

/**
 * The child page's path behind its parent's address, and the name of its route, where they are not the key and the
 * route of its tab: a child that shares a tab with a sibling, or holds a record of its own, such as versions/{version}.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ChildAddress
{
    public function __construct(public string $path, public string $name) {}
}
