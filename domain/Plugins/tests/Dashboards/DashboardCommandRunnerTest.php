<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Dashboards;

use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Plugins\Commands\MakeDashboard\MakeDashboardCommand;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Dashboards\DashboardCommandRunner;
use Domain\Plugins\Models\PluginDashboard;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsDashboards;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(DashboardCommandRunner::class)]
final class DashboardCommandRunnerTest extends PluginPageTestCase
{
    use SeedsDashboards;

    public function test_what_the_command_prints_becomes_the_dashboard(): void
    {
        $choice = $this->choiceWithDashboard();

        $this->commandPrints('Overview');

        $dashboard = $this->madeFor($choice);

        $this->assertSame('overview', $dashboard->start);
        $this->assertSame('Overview', $dashboard->pages[0]['title']);
        $this->assertNotNull($dashboard->made_at);
        $this->assertNull($dashboard->failure);
        $this->assertSame(['sh', 'tools/dashboard.sh', '/tmp/input.json'], $this->started[0]->command);
        $this->assertSame([], $this->started[0]->mounts);
        $this->assertSame(self::SCANNER, $this->started[0]->image);
        $this->assertSame('sh', $this->started[0]->entrypoint->get()[0]);
    }

    public function test_a_release_that_brings_no_image_needs_an_update_and_runs_no_command(): void
    {
        $permissions = ['project.read', 'checks.run', 'dashboard.show'];

        $release = $this->approvedImport($this->owner, '1.0.0', $permissions, [
            'manifestVersion' => 2,
            'dashboard' => [
                'title' => 'Words',
                'command' => ['sh', 'tools/dashboard.sh'],
            ],
        ]);

        $choice = $this->switchedOnFor($this->projectWithCheckout(), $release);

        $this->commandPrints('Overview');

        $this->assertStringContainsString(route('plugins.show', $choice->pluginId), $this->madeFor($choice)->failure);
        $this->assertSame([], $this->started);
    }

    public function test_the_last_good_one_stays_with_what_went_wrong_after_it(): void
    {
        $choice = $this->choiceWithDashboard();

        $this->commandPrints('Overview');
        $this->madeFor($choice);

        $this->commandEnds(new ContainerResult(new Some(2), '', new Some("no such file\n")));

        $failed = $this->madeFor($choice);

        $this->assertSame('Overview', $failed->pages[0]['title']);
        $this->assertSame(__('plugins.dashboard.refused.failed', ['errors' => 'no such file']), $failed->failure);

        $this->commandEnds(new ContainerResult(new None(), ''));
        $this->assertSame(__('plugins.dashboard.refused.out_of_time'), $this->madeFor($choice)->failure);

        $this->commandEnds(new ContainerResult(new Some(0), 'Overview'));
        $this->assertSame(__('plugins.dashboard.refused.not_json'), $this->madeFor($choice)->failure);

        $this->commandPrints('Again');
        $this->assertNull($this->madeFor($choice)->failure);
    }

    public function test_a_command_that_reads_the_project_sees_only_the_copy_of_the_newest_check(): void
    {
        $choice = $this->choiceWithDashboard(['command' => ['cat', '{project}/coverage.json']]);

        $this->commandPrints('Overview');

        $this->assertSame(__('plugins.dashboard.refused.not_checked'), $this->madeFor($choice)->failure);

        $this->checkRunOf($choice, [
            'state' => 'passed',
            'snapshot_folder' => 'kept',
        ]);

        $this->assertNull($this->madeFor($choice)->failure);

        $this->assertCount(1, $this->started);
        $this->assertSame(['cat', '/project/coverage.json'], $this->started[0]->command);
        $this->assertSame('/project', $this->started[0]->mounts[0]->target);
        $this->assertSame('kept', $this->started[0]->mounts[0]->subpath->get());
        $this->assertTrue($this->started[0]->mounts[0]->isReadOnly);
    }

    public function test_a_plugin_that_is_off_makes_none(): void
    {
        $choice = $this->choiceWithDashboard();

        $this->commandPrints('Overview');

        $this->madeFor($choice);

        $seenRevision = $this->storedChoice($choice)->grant_revision;

        $this->dispatch(new SwitchPluginOffCommand($choice->pluginId, $choice->projectId, $seenRevision));

        $this->assertSame('No dashboard', $this->madeFor($choice)->failure);
        $this->assertCount(1, $this->started);
    }

    public function test_it_is_made_again_when_a_check_ends(): void
    {
        $choice = $this->choiceWithDashboard();

        $this->commandPrints('After the check');
        $this->dispatch(new StartPluginCheckCommand($choice->pluginId, $choice->projectId));

        $this->assertCount(1, $this->started);
        $this->assertSame('After the check', $this->dashboardOf($choice)->pages[0]['title']);
    }

    /**
     * The dashboard after another one was requested.
     */
    private function madeFor(ProjectPluginResource $choice): PluginDashboard
    {
        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));

        return $this->dashboardOf($choice);
    }
}
