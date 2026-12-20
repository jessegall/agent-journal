<?php

declare(strict_types=1);

namespace Tests\Support\Attributes;

use Attribute;

/**
 * Names the terminal menu a test class tests.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TerminalMenuTest
{
    /**
     * @param  class-string  $subject
     */
    public function __construct(public string $subject) {}
}
