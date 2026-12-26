<?php

declare(strict_types=1);

namespace App\Mcp\Attributes;

use Attribute;

/**
 * Has an agent get the whole answer of a tool, however long: without it Claude Code keeps a long one back. Codex has a
 * limit for every tool in the settings the journal gives it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class WholeOutput
{
    /**
     * What Claude Code reads beside a tool, with the most characters it takes.
     */
    public const array META = ['anthropic/maxResultSizeChars' => 500_000];
}
