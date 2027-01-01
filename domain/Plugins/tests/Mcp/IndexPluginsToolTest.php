<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Plugins\Mcp\Tools\IndexPluginsTool;
use Domain\Plugins\Models\Plugin;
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
        $plugin = Plugin::query()->named('line-counter')->firstOrFail();

        JournalServer::tool(IndexPluginsTool::class, [])
            ->assertSee(['line-counter', $plugin->id, $plugin->displayName()]);
    }

    public function test_a_plugin_has_no_number_to_be_found_by(): void
    {
        $this->switchedOnPlugin(self::CAPTURED);

        JournalServer::tool(IndexPluginsTool::class, ['number' => 1])->assertHasErrors();
    }
}
