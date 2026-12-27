<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Mcp\Tools\StartPluginCheckTool;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Support\RunsPluginChecks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartPluginCheckTool::class)]
final class StartPluginCheckToolTest extends EngineTestCase
{
    use RunsPluginChecks;
    use SeedsAccounts;

    public function test_an_owner_starts_a_check_and_an_agent_does_not(): void
    {
        $this->checkerReports(self::passed());

        $check = ['plugin' => $this->switchedOnPlugin(self::CAPTURED), 'project' => self::PROJECT];

        JournalServer::tool(StartPluginCheckTool::class, $check)->assertHasNoErrors();

        $this->asActor($this->agentActor(), static function () use ($check): void {
            JournalServer::tool(StartPluginCheckTool::class, $check)->assertHasErrors();
        });

        $plugin = Plugin::query()->findOrFail($check['plugin']);

        $this->assertSame(CheckRunState::Passed, $plugin->checkRuns()->forChecks()->sole()->state);
    }
}
