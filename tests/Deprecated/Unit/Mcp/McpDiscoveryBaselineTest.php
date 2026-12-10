<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Mcp;

use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Mcp\Support\McpCatalogue;
use App\Engine\Reflection\Reflector;
use Tests\Deprecated\TestCase;

/**
 * Runtime ownership of controllers and MCP discovery: while packages move from src/Mcp to src/Mcp/Tools and
 * src/Mcp/Resources, the MCP server offers exactly the tool names and resource addresses of its fixture.
 */
final class McpDiscoveryBaselineTest extends TestCase
{
    /**
     * Every installed domain, since the tools of them all are what this test reads.
     */
    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 3));
    }

    public function test_the_discovered_tools_and_resources_equal_the_baseline(): void
    {
        $catalogue = $this->app->make(McpCatalogue::class);
        $tools = array_map(
            fn (string $tool) => Reflector::of($tool)->newInstanceWithoutConstructor()->name(),
            $catalogue->toolClasses(),
        );
        $resources = array_map(
            fn (string $resource) => Reflector::of($resource)->newInstanceWithoutConstructor()->uri(),
            $catalogue->resourceClasses(),
        );
        sort($tools);
        sort($resources);

        $this->assertSame(self::baseline('mcp-tools'), $tools);
        $this->assertSame(self::baseline('mcp-resources'), $resources);
        $this->assertContains('tasks_create', $tools);
        $this->assertContains('documents_create', $tools);
        $this->assertContains('journal://v1/reports/{id}', $resources);
    }

    /**
     * @return list<string>
     */
    private static function baseline(string $name): array
    {
        $json = (string) file_get_contents(base_path("tests/Deprecated/Fixtures/McpDiscovery/{$name}.json"));

        return json_decode(
            $json,
            true,
            flags: JSON_THROW_ON_ERROR,
        );
    }
}
