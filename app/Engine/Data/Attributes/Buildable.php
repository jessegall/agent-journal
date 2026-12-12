<?php

declare(strict_types=1);

namespace App\Engine\Data\Attributes;

use Attribute;

/**
 * Marks a value class built with many values, so the data builder generator gives it a fluent builder().
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Buildable {}
