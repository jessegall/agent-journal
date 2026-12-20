<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes\Marks;

use Attribute;

/**
 * Marks a lamp that breaks.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Fragile {}
