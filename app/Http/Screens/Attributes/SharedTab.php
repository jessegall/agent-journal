<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use Attribute;

/**
 * Makes a page a child that opens under the tab of a sibling, such as one record of the list the tab shows, so it gets no
 * tab of its own.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class SharedTab
{
    /**
     * @param  class-string  $sibling
     */
    public function __construct(public string $sibling) {}
}
