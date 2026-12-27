<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Plugins\Mcp\Tools\IndexPluginsTool;
use Domain\Plugins\Tests\Support\RunsPluginChecks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexPluginsTool::class)]
final class IndexPluginsToolTest extends EngineTestCase
{
    use RunsPluginChecks;

    public function test_an_owner_finds_the_plugin(): void
    {
        $this->switchedOnPlugin(self::CAPTURED);

        JournalServer::tool(IndexPluginsTool::class, [])->assertSee('code-commandments');
    }
}
