<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Enums;

/**
 * Where a search was asked: the agent's search tool or the user's search dialog.
 *
 * @deprecated
 */
enum SearchSurface: string
{
    case AgentTool = 'agent_tool';
    case Palette = 'palette';

    public function needsReadGrant(): bool
    {
        return $this === self::AgentTool;
    }
}
