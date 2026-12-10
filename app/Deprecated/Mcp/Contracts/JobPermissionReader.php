<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Contracts;

use App\Deprecated\Mcp\Tools\JournalTool;

/**
 * @deprecated
 */
interface JobPermissionReader
{
    /**
     * Whether the current agent's job may use the tool.
     */
    public function allows(JournalTool $tool): bool;
}
