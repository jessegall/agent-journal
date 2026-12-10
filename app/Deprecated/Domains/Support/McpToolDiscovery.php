<?php

declare(strict_types=1);

namespace App\Deprecated\Domains\Support;

use App\Deprecated\Mcp\Tools\JournalTool;
use App\Deprecated\Support\ProjectCode;

/**
 * Discovers concrete tools in a domain's MCP directory in filename order; a missing directory holds none.
 *
 * @deprecated
 */
final readonly class McpToolDiscovery
{
    /**
     * The folder a package's MCP classes of one role, Tools or Resources, are read from.
     */
    public static function rootOf(string $sourceFolder, string $role): string
    {
        return "{$sourceFolder}/Mcp/{$role}";
    }

    /**
     * @return list<class-string<JournalTool>>
     */
    public static function classesIn(string $folder): array
    {
        return ProjectCode::in($folder, JournalTool::class);
    }
}
