<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use Attribute;

/**
 * The page the child screens of a layout open beside: a child's address is that page's address and the child's key.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ParentPage
{
    /**
     * @param  class-string  $page
     */
    public function __construct(public string $page) {}
}
