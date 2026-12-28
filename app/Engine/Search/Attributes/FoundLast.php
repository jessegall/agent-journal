<?php

declare(strict_types=1);

namespace App\Engine\Search\Attributes;

use Attribute;

/**
 * A record that a search finds after the others, as there are many of them and nobody looks for one by its words first.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class FoundLast {}
