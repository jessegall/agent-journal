<?php

declare(strict_types=1);

namespace Tests\Support\Attributes;

use Attribute;

/**
 * Marks a test that walks all pages or terminal screens and has no single subject.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class WalkerTest {}
