<?php

declare(strict_types=1);

namespace App\Mcp\Attributes;

use Attribute;

/**
 * Has an agent on Claude Code get a tool's answer of up to 500,000 characters whole, where it keeps back a shorter one
 * without this. Codex has one limit for every tool, in the settings the journal gives it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class WholeOutput
{
    /**
     * What Claude Code reads beside a tool, with the most characters it takes.
     */
    public const array MAX_SIZE_META = ['anthropic/maxResultSizeChars' => 500_000];
}
