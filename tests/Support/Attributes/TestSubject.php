<?php

declare(strict_types=1);

namespace Tests\Support\Attributes;

use Attribute;

/**
 * Names the one class, script or migration a test class tests.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TestSubject
{
    public function __construct(public string $subject) {}
}
