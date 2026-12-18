<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ConstructorParameters;

use Attribute;

/**
 * The label of a shelf.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ShelfLabel
{
    /**
     * @param  string  $text
     * @param  bool  $isBroad  whether the label runs over the whole shelf
     * @param  string  $colour
     */
    public function __construct(
        public string $text,
        public bool $isBroad = false,
        public string $colour = 'white',
    ) {}
}
