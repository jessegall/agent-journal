<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes\Marks;

use Attribute;

/**
 * The label on a lamp.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Label
{
    public function __construct(public string $text) {}
}
