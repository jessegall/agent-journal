<?php

declare(strict_types=1);

namespace Tests\Support\Attributes;

use Attribute;

/**
 * Marks a test that goes over every page of the journal by its routes, and so names no single subject.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class EveryPageTest {}
