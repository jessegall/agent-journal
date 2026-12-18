<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\NamedArguments\Target;

use Attribute;

/**
 * A glow of one colour, given to a property.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Glow
{
    public function __construct(public string $shade = 'warm') {}
}
