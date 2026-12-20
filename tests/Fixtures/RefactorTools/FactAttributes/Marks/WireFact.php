<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes\Marks;

use Attribute;

/**
 * The shop, the colour and the length of a wire.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class WireFact
{
    public function __construct(public string $shop, public string $colour, public int $length) {}

    /**
     * What the wire says about itself.
     */
    public static function of(string|object $wire): self
    {
        return new self('', '', 0);
    }
}
