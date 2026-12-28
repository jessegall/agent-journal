<?php

declare(strict_types=1);

namespace App\Mcp\Attributes;

use Attribute;

/**
 * Has a tool stand ready for an agent on Claude Code from the start, where it has to search for one without this. Only
 * for the few tools every agent uses, as each takes a place in its context.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class AlwaysLoaded
{
    /**
     * What Claude Code reads beside a tool.
     */
    public const array META = ['anthropic/alwaysLoad' => true];
}
