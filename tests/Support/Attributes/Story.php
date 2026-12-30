<?php

declare(strict_types=1);

namespace Tests\Support\Attributes;

use Attribute;

/**
 * Marks a test in tests/Stories that plays a whole story through the journal, with what it plays in a few words.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Story
{
    public function __construct(public string $plays) {}
}
