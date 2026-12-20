<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

use Attribute;

/**
 * Names the parts on a shelf.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Stock
{
    /**
     * @param  array<string, class-string>  $bulbs
     * @param  list<class-string>  $shades
     * @param  list<class-string>  $sockets
     */
    public function __construct(public array $bulbs = [], public array $shades = [], public array $sockets = []) {}
}
