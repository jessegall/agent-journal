<?php

declare(strict_types=1);

namespace App\Http\Examples\Attributes;

use App\Http\Pages\PageObject;
use Attribute;

/**
 * Names the page a class gives an example of.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ExampleOf
{
    /**
     * @param  class-string<PageObject>  $page
     */
    public function __construct(public string $page) {}
}
