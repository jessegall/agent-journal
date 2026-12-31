<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Mcp\Tools\StartPluginCheckTool;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Support\RunsPluginChecks;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartPluginCheckTool::class)]
final class StartPluginCheckToolTest extends EngineTestCase
{
    use RunsPluginChecks;
    use SeedsAccounts;

    public function test_an_owner_starts_a_check_and_an_agent_does_not(): void
    {
        $this->scannerPrints(self::passed());

        $check = [
            'plugin' => $this->switchedOnPlugin(self::CAPTURED),
            'project' => self::PROJECT,
        ];

        Queue::fake([RunPluginCheck::class]);

        JournalServer::tool(StartPluginCheckTool::class, $check)->assertHasNoErrors();

        $this->asActor($this->agentActor(), static function () use ($check): void {
            JournalServer::tool(StartPluginCheckTool::class, $check)->assertHasErrors();
        });

        $plugin = Plugin::query()->findOrFail($check['plugin']);
        $run = $plugin->checkRuns()->forChecks()->sole();
        $job = Queue::pushed(RunPluginCheck::class)->sole();

        $this->assertSame($run->id, $job->runId);

        $this->app->call($job->handle(...));

        $this->assertSame(CheckRunState::Passed, $run->refresh()->state);
    }

    public function test_a_release_without_an_image_is_answered_with_the_need_for_an_update_and_its_link(): void
    {
        $this->prepareProject(self::CAPTURED);

        $pluginId = $this->switchOn($this->stageWithoutImage());

        JournalServer::tool(StartPluginCheckTool::class, [
            'plugin' => $pluginId,
            'project' => self::PROJECT,
        ])
            ->assertHasErrors()
            ->assertSee(route('plugins.show', $pluginId));
    }
}
