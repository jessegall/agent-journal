<?php

declare(strict_types=1);

namespace App\Engine\Testing\Attributes;

use Attribute;

/**
 * Names the command, page or MCP tool a domain's test class tests.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Tests
{
    /**
     * @param  class-string  $subject
     */
    public function __construct(public string $subject) {}
}
