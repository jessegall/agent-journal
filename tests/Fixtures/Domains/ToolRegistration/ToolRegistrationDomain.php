<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\ToolRegistration;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use App\Deprecated\Mcp\Contracts\McpToolProvider;
use Tests\Fixtures\Domains\ToolRegistration\Mcp\RegisteredReadTool;

/**
 * A fixture domain that offers agents one MCP read tool.
 */
final class ToolRegistrationDomain extends Domain implements McpToolProvider
{
    public function description(): string
    {
        return 'A fixture domain with an MCP tool.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    public function mcpTools(): array
    {
        return [RegisteredReadTool::class];
    }

    public function mcpResources(): array
    {
        return [];
    }

    public function overviewContributions(): array
    {
        return [];
    }
}
