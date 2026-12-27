<?php

declare(strict_types=1);

namespace Tests\Support\Attributes;

use Attribute;

/**
 * Names the MCP tool a test class tests.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class ToolTest
{
    /**
     * @param  class-string  $subject
     */
    public function __construct(public string $subject) {}
}
