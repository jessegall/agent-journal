<?php

declare(strict_types=1);

namespace App\Mcp\Contracts;

use App\Mcp\ToolGroup;

/**
 * Names tools that are no class of the journal or of a domain, such as those of plugins, for a reader who looks through
 * every tool there is.
 */
interface ToolGroupSource
{
    /**
     * Its groups of tools, each with one tool or more.
     *
     * @return list<ToolGroup>
     */
    public function groups(): array;
}
